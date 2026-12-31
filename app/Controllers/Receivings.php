<?php

namespace App\Controllers;

use App\Libraries\Receiving_lib;
use App\Libraries\Token_lib;
use App\Libraries\RegisterGuard;
use App\Libraries\RegisterChoice;
use App\Libraries\Barcode_lib;
use App\Models\Inventory;
use App\Models\Item;
use App\Models\Item_kit;
use App\Models\Receiving;
use App\Models\Stock_location;
use App\Models\Supplier;
use CodeIgniter\HTTP\ResponseInterface;
use Config\OSPOS;
use Config\Services;
use ReflectionException;

class Receivings extends Secure_Controller
{
    private Receiving_lib $receiving_lib;
    private Token_lib $token_lib;
    private Barcode_lib $barcode_lib;
    private Inventory $inventory;
    private Item $item;
    private Item_kit $item_kit;
    private Receiving $receiving;
    private Stock_location $stock_location;
    private Supplier $supplier;
    private array $config;

    public function __construct()
    {
        parent::__construct('receivings');

        $this->receiving_lib = new Receiving_lib();
        $this->token_lib = new Token_lib();
        $this->barcode_lib = new Barcode_lib();

        $this->inventory = model(Inventory::class);
        $this->item_kit = model(Item_kit::class);
        $this->item = model(Item::class);
        $this->receiving = model(Receiving::class);
        $this->stock_location = model(Stock_location::class);
        $this->supplier = model(Supplier::class);
        $this->config = config(OSPOS::class)->settings;
    }

    /**
     * @return string
     */
    public function getIndex(): string
    {
        return $this->_reload();
    }

    public function getFreight(): string
    {
        $actor=(int)$this->employee->get_logged_in_employee_info()->person_id;
        if (!\App\Libraries\StoreOps::permit($actor,'freight_pay'))
            return $this->_reload(['error'=>'لا تملك صلاحية سندات صرف النقل.']);
        return view('receivings/freight',[
            'balances'=>\App\Libraries\PurchaseCosts::balances(),
            'vouchers'=>\App\Libraries\StoreOps::all("SELECT moment,detail,-cash amount FROM @pops_events
                WHERE kind='سند صرف نقل' ORDER BY moment DESC LIMIT 100"),
            'nonce'=>bin2hex(random_bytes(16))
        ]);
    }

    public function postFreight()
    {
        $actor=(int)$this->employee->get_logged_in_employee_info()->person_id;
        $p=$this->request->getPost();
        try {
            if (($p['approve']??'')!=='1') throw new \DomainException('أكّد صرف المبلغ من الصندوق.');
            $voucher=\App\Libraries\PurchaseCosts::pay($actor,(int)($p['invoice']??0),
                $p['amount']??'',$p['recipient']??'',$p['nonce']??'');
            return redirect()->to('receivings/freight')->with('paid_notice','تم اعتماد سند الصرف '.$voucher);
        } catch (\DomainException $e) {
            $message=$e->getMessage();
        } catch (\Throwable $e) {
            log_message('error','Freight payment: '.$e->getMessage());
            $message='تعذّر تأكيد الصرف. راجع السندات قبل إعادة المحاولة.';
        }
        return redirect()->to('receivings/freight')->with('pay_error',$message);
    }

    /**
     * Returns search suggestions for an item. Used in app/Views/sales/register.php
     *
     * @return ResponseInterface
     * @noinspection PhpUnused
     */
    public function getItemSearch(): ResponseInterface
    {
        $search = $this->request->getGet('term');
        $suggestions = $this->item->get_search_suggestions($search, ['search_custom' => false, 'is_deleted' => false], true);
        $suggestions = array_merge($suggestions, $this->item_kit->get_search_suggestions($search));

        return $this->response->setJSON($suggestions);
    }

    /**
     * Gets search suggestions for a stock item. Used in app/Views/receivings/receiving.php
     *
     * @return ResponseInterface
     * @noinspection PhpUnused
     */
    public function getStockItemSearch(): ResponseInterface
    {
        $search = $this->request->getGet('term');
        $suggestions = $this->item->get_stock_search_suggestions($search, ['search_custom' => false, 'is_deleted' => false], true);
        $package=$this->item->get_package_barcode((string)$search);
        if($package)array_unshift($suggestions,['byCode'=>true,'value'=>$search,'label'=>($package['unit_type']==='pack'?'باكت':'كرتون').' × '.(int)$package['quantity_multiplier'].' · '.$search]);
        $suggestions = array_merge($suggestions, $this->item_kit->get_search_suggestions($search));

        return $this->response->setJSON($suggestions);
    }

    /**
     * Set supplier if it exists in the database. Used in app/Views/receivings/receiving.php
     *
     * @return string
     * @noinspection PhpUnused
     */
    public function postSelectSupplier(): string
    {
        $supplier_id = $this->request->getPost('supplier', FILTER_SANITIZE_NUMBER_INT);
        if ($this->supplier->exists($supplier_id)) {
            $this->receiving_lib->set_supplier($supplier_id);
        }

        return $this->_reload();
    }

    /**
     * Change receiving mode for current receiving. Used in app/Views/receivings/receiving.php
     *
     * @return string
     * @noinspection PhpUnused
     */
    public function postChangeMode(): string
    {
        $stockDestination = $this->request->getPost('stock_destination', FILTER_SANITIZE_FULL_SPECIAL_CHARS);
        $stockSource = $this->request->getPost('stock_source', FILTER_SANITIZE_NUMBER_INT);

        if ((!$stockSource || $stockSource == $this->receiving_lib->get_stock_source()) &&
            (!$stockDestination || $stockDestination == $this->receiving_lib->get_stock_destination())
        ) {
            $this->receiving_lib->clear_reference();
            $mode = $this->request->getPost('mode', FILTER_SANITIZE_FULL_SPECIAL_CHARS);
            if($this->receiving_lib->get_cart()&&$mode!==$this->receiving_lib->get_mode())return $this->_reload(['error'=>'أكمل الفاتورة أو ألغها أولًا.']);
            $this->receiving_lib->set_mode($mode);
        } elseif ($this->stock_location->is_allowed_location($stockSource, 'receivings') &&
            ($stockDestination === null ||
                $this->stock_location->is_allowed_location((int) $stockDestination, 'receivings'))
        ) {
            if($this->receiving_lib->get_cart()&&(int)$stockSource!==(int)$this->receiving_lib->get_stock_source())return $this->_reload(['error'=>'أكمل الفاتورة قبل تغيير مخزن المصدر.']);
            $this->receiving_lib->set_stock_source($stockSource);
            if($stockDestination!==null)$this->receiving_lib->set_stock_destination($stockDestination);
        }

        return $this->_reload();
    }

    /**
     * Sets receiving comment. Used in app/Views/receivings/receiving.php
     * @return ResponseInterface
     * @noinspection PhpUnused
     */
    public function postSetComment(): ResponseInterface
    {
        $this->receiving_lib->set_comment($this->request->getPost('comment', FILTER_SANITIZE_FULL_SPECIAL_CHARS));
        return $this->response->setJSON(['success' => true]);
    }

    /**
     * Sets the print after sale flag for the receiving. Used in app/Views/receivings/receiving.php
     * @return ResponseInterface
     * @noinspection PhpUnused
     */
    public function postSetPrintAfterSale(): ResponseInterface
    {
        $this->receiving_lib->set_print_after_sale($this->request->getPost('recv_print_after_sale') != null);
        return $this->response->setJSON(['success' => true]);
    }

    /**
     * Sets the reference number for the receiving.  Used in app/Views/receivings/receiving.php
     * @return ResponseInterface
     * @noinspection PhpUnused
     */
    public function postSetReference(): ResponseInterface
    {
        $this->receiving_lib->set_reference($this->request->getPost('recv_reference', FILTER_SANITIZE_FULL_SPECIAL_CHARS));
        return $this->response->setJSON(['success' => true]);
    }

    /**
     * Add an item to the receiving. Used in app/Views/receivings/receiving.php
     *
     * @return string
     * @noinspection PhpUnused
     */
    public function postAdd(): string
    {
        $data = [];

        $mode = $this->receiving_lib->get_mode();
        $lineUnit=null;
        if($this->request->getPost('picked_id')){
            try{
                $selected=RegisterChoice::verify($this->request,true,(int)$this->receiving_lib->get_stock_source());
                $lineUnit=RegisterChoice::measure($this->request,$selected);
            }
            catch(\DomainException $e){return $this->_reload(['error'=>$e->getMessage()]);}
            $unit=$lineUnit['unit'];
            $item_id_or_number_or_item_kit_or_receipt=$selected['code'];
            $quantity=$lineUnit['qty'];
            $factor=$lineUnit['factor'];
            $byWeight=$manual=$lineUnit['weighted'];
            $package=$factor>1;
            $barcodeItem=true;
        }else{
            $item_id_or_number_or_item_kit_or_receipt = $this->request->getPost('item', FILTER_SANITIZE_FULL_SPECIAL_CHARS);
            $raw = trim((string)$this->request->getPost('item'));
            $unit = (string)$this->request->getPost('market_unit');
            $package = $this->item->get_package_barcode($raw);
            $barcodeItem = $this->item->get_info_by_id_or_number($raw,false);
            $count=\App\Libraries\StoreOps::digits((string)$this->request->getPost('unit_count'));
            if($count==='')$count='1';
            if(!in_array($unit,['','auto','piece','pack','carton','kg','gram','ton','mg'],true))
                return $this->_reload(['error'=>'وحدة غير معروفة.']);
            if(in_array($unit,['kg','gram','ton','mg'],true))$count='1';
            if(!preg_match('/^[1-9][0-9]{0,5}$/D',$count))return $this->_reload(['error'=>'أدخل عددًا صحيحًا موجبًا للوحدات.']);
            if(in_array($unit,['pack','carton'],true)){
                $key=(int)($package['item_id']??$barcodeItem->item_id??0);
                $package=$key?$this->item->get_package_barcode_for_item($key,$unit):null;
                if(!$package)return $this->_reload(['error'=>'عرّف الوحدة المختارة في بطاقة الصنف أولًا.']);
            }
            if($package && $unit!=='piece'){
                $factor=(float)$package['quantity_multiplier'];
                if($factor<2||$factor!==floor($factor)||$factor*(int)$count>999999999||$this->item->getInfo((int)$package['item_id'])->is_serialized)
                    return $this->_reload(['error'=>'راجع حجم العبوة أو العدد أو الرقم التسلسلي.']);
            }
            if($barcodeItem && $barcodeItem->is_serialized && (int)$count>1)return $this->_reload(['error'=>'أدخل كل رقم تسلسلي منفردًا.']);
            if ($package) {
                $item_id_or_number_or_item_kit_or_receipt = $this->item->marketUnitCode((int)$package['item_id']);
                if ($item_id_or_number_or_item_kit_or_receipt === '') return $this->_reload(['error'=>'أضف باركود الحبة للصنف أولًا.']);
                $carton = $unit !== 'piece';
                $price = null;
                $quantity = 1;
                if ($carton) $item_id_or_number_or_item_kit_or_receipt = $package['barcode'];
            } elseif ($barcodeItem && $raw!=='' && (string)$barcodeItem->item_number === $raw) {
                $item_id_or_number_or_item_kit_or_receipt = $raw;
                $quantity=1;
                $price=null;
            } else {
                $this->token_lib->parse_barcode($quantity, $price, $item_id_or_number_or_item_kit_or_receipt);
            }

            if($package||$barcodeItem)$quantity=bcmul((string)$quantity,$count,3);
            if(in_array($unit,['kg','gram','mg','ton'],true) && $barcodeItem &&
                ($this->item->get_package_barcode_for_item((int)$barcodeItem->item_id,'pack') ||
                 $this->item->get_package_barcode_for_item((int)$barcodeItem->item_id,'carton')))
                return $this->_reload(['error'=>'هذا الصنف معرّف بالعبوات. للوزن استخدم صنفًا مسعّرًا بالكيلو.']);
            $manual=in_array($unit,['kg','gram','ton','mg'],true);
            $byWeight=$manual||(!$package&&!$barcodeItem&&(float)$quantity!=(int)$quantity);
            if($manual){
                $quantity=\App\Libraries\StoreOps::weight((string)$this->request->getPost('weight'),$unit);
                if(!$barcodeItem||$package||$barcodeItem->is_serialized||$quantity===''||$mode==='requisition')
                    return $this->_reload(['error'=>'اختر صنفاً بالكيلو وأدخل وزناً موجباً حتى ثلاث منازل للكيلو أو جرامات صحيحة.']);
                $item_id_or_number_or_item_kit_or_receipt=$raw;
            }
        }
        $basket=$this->receiving_lib->get_cart();$head=reset($basket);
        $code=(string)($this->request->getPost('buy_code')??'');
        $rate='1';$local=null;
        $multiplier=$lineUnit['factor']??null;
        if($lineUnit&&$lineUnit['cost']!==null&&$code==='')$local=(float)$lineUnit['cost']/$multiplier;
        $boxPrice=\App\Libraries\StoreOps::digits((string)$this->request->getPost('package_cost'));
        if($boxPrice!==''){
            if(!$package||$unit==='piece'||$manual||$code!==''||!preg_match('/^\d{1,10}(\.\d{1,2})?$/D',$boxPrice)||$boxPrice<=0)
               return $this->_reload(['error'=>'تكلفة العبوة تخص باكتًا أو كرتونًا واحدًا بالعملة الأساسية فقط.']);
            if(bcmod(bcmul($boxPrice,'100',0),(string)(int)$factor,0)!=='0')
               return $this->_reload(['error'=>'لا يمكن تمثيل تكلفة الحبة بمنزلتين بدقة. راجع تكلفة العبوة قبل الإضافة.']);
            $local=bcdiv($boxPrice,(string)(int)$factor,2);
        }
        if($basket && $code!==($head['buy_code']??''))return $this->_reload(['error'=>'أكمل الفاتورة الحالية قبل تغيير العملة.']);
        if($code!==''){
            if($mode!=='receive'||!in_array($code,['SAR','USD'],true)||$this->receiving_lib->get_supplier()<=0||(!$barcodeItem&&!$package)||!\App\Libraries\StoreOps::permit((int)$this->employee->get_logged_in_employee_info()->person_id,'fx'))
                return $this->_reload(['error'=>'اختر المورد وصنفاً عاديًا وتحقق من صلاحية العملة.']);
            $rate=$head['buy_rate']??\App\Libraries\StoreOps::quote($code);
            $quoted=(string)$this->request->getPost('buy_rate_'.$code);
            $foreign=\App\Libraries\StoreOps::digits((string)$this->request->getPost('buy_price'));
            if($rate<=0||!preg_match('/^\d{1,12}(\.\d{1,6})?$/D',$quoted)||bccomp($quoted,$rate,6)!==0)
                return $this->_reload(['error'=>'راجع السعر الحالي في السياسات والأسعار، ثم أعد الإضافة.']);
            if(!preg_match('/^\d{1,8}(\.\d{1,4})?$/D',$foreign)||$foreign<=0)return $this->_reload(['error'=>'أدخل تكلفة الحبة أو الكيلو بالعملة المختارة.']);
            $local=bcadd(bcmul($foreign,$rate,10),'0.005',2);
            if($local<=0||$local>9999999999)return $this->_reload(['error'=>'راجع سعر الوحدة بعد التحويل.']);
        }
        $quantity = ($mode == 'receive' || $mode == 'requisition') ? $quantity : -$quantity;
        $item_location = $this->receiving_lib->get_stock_source();
        $discount = $this->config['default_receivings_discount'];
        $discountType = $this->config['default_receivings_discount_type'];

        if ($mode == 'return' && $this->receiving->is_valid_receipt($item_id_or_number_or_item_kit_or_receipt)) {
            if($basket)return $this->_reload(['error'=>'أفرغ السلة قبل استرجاع فاتورة.']);
            $this->receiving_lib->return_entire_receiving($item_id_or_number_or_item_kit_or_receipt);
        } elseif ($this->item_kit->is_valid_item_kit($item_id_or_number_or_item_kit_or_receipt)) {
            $this->receiving_lib->add_item_kit($item_id_or_number_or_item_kit_or_receipt, $item_location, $discount, $discountType);
        } elseif (!$this->receiving_lib->add_item($item_id_or_number_or_item_kit_or_receipt,(float)$quantity,$item_location,$discount,$discountType,$local,null,null,$multiplier,null,false,$byWeight,$code,$rate,$lineUnit['label']??'')) {
            $data['error'] = lang('Receivings.unable_to_add_item');
        }

        return $this->_reload($data);
    }

    /**
     * Edit line item in current receiving. Used in app/Views/receivings/receiving.php
     *
     * @param int|string|null $itemId
     * @return string
     * @noinspection PhpUnused
     */
    public function postEditItem(int|string|null $itemId): string
    {
        $data = [];

        $validationRule = [
            'price'    => 'trim|required|decimal_locale',
            'quantity' => 'trim|required|decimal_locale',
            'discount' => 'trim|permit_empty|decimal_locale',
        ];

        $price = parse_decimals($this->request->getPost('price'));
        $row=$this->receiving_lib->get_cart()[$itemId]??null;
        if(!$row)return $this->_reload(['error'=>'أعد فتح الفاتورة.']);
        $rawQty=\App\Libraries\StoreOps::digits((string)$this->request->getPost('quantity'));
        if(!empty($row['by_weight'])){
            $quantity=\App\Libraries\StoreOps::weight(ltrim($rawQty,'-'),'kg');
            if($quantity===''||($this->receiving_lib->get_mode()!=='return'&&str_starts_with($rawQty,'-')))return $this->_reload(['error'=>'أدخل الوزن بالكيلو حتى ثلاث منازل.']);
            if($this->receiving_lib->get_mode()==='return')$quantity=-$quantity;
            unset($validationRule['quantity']);
        }else $quantity=parse_quantity($this->request->getPost('quantity'));
        $rawReceivingQuantity = parse_quantity($this->request->getPost('receiving_quantity'));

        $description = $this->request->getPost('description', FILTER_SANITIZE_FULL_SPECIAL_CHARS);
        $serialNumber = $this->request->getPost('serialnumber', FILTER_SANITIZE_FULL_SPECIAL_CHARS) ?? '';
        $discountType = $this->request->getPost('discount_type', FILTER_SANITIZE_NUMBER_INT);
        $discount = $discountType
            ? parse_quantity(filter_var($this->request->getPost('discount'), FILTER_SANITIZE_NUMBER_FLOAT, FILTER_FLAG_ALLOW_FRACTION))
            : parse_decimals(filter_var($this->request->getPost('discount'), FILTER_SANITIZE_NUMBER_FLOAT, FILTER_FLAG_ALLOW_FRACTION));

        $receivingQuantity = filter_var($rawReceivingQuantity, FILTER_SANITIZE_NUMBER_FLOAT, FILTER_FLAG_ALLOW_FRACTION);

        if(!empty($row['by_weight']))$receivingQuantity=1;
        if(empty($row['by_weight']) && ((float)$quantity!=floor((float)$quantity) || (float)$receivingQuantity!=(float)$row['receiving_quantity']) &&
          ($this->item->get_package_barcode_for_item((int)$row['item_id'],'pack')||$this->item->get_package_barcode_for_item((int)$row['item_id'],'carton')))
            return $this->_reload(['error'=>'استخدم أعدادًا صحيحة. لتغيير الوحدة أضف الصنف بالوحدة المطلوبة.']);
        if((float)$row['receiving_quantity']>1 && ((float)$quantity!=floor((float)$quantity)||(float)$receivingQuantity!=(float)$row['receiving_quantity']))
            return $this->_reload(['error'=>'عدد العبوات يجب أن يكون صحيحًا. لتغيير الوحدة احذف السطر وأعد إضافته.']);
        if(!empty($row['buy_code']))$price=$row['price'];
        if(!$quantity||$price<0||$receivingQuantity<=0)return $this->_reload(['error'=>'راجع الوزن أو الكمية أو السعر.']);
        if ($this->validate($validationRule)) {
            $this->receiving_lib->edit_item($itemId,(string)$description,$serialNumber,$quantity,$discount??0,$discountType,$price,$receivingQuantity);
        } else {
            $data['error'] = lang('Receivings.error_editing_item');
        }

        return $this->_reload($data);
    }

    /**
     * Edit a receiving. Used in app/Controllers/Receivings.php
     * @param $receiving_id
     * @return string
     * @noinspection PhpUnused
     */
    public function getEdit($receiving_id): ResponseInterface|string
    {
        $personId = $this->session->get('person_id');

        if (!$this->employee->has_grant('reports_receivings', $personId)) {
            return redirect()->to('no_access/receivings/reports_receivings');
        }

        $data = [];

        $data['suppliers'] = ['' => 'No Supplier'];
        foreach ($this->supplier->get_all()->getResult() as $supplier) {
            $data['suppliers'][$supplier->person_id] = $supplier->first_name . ' ' . $supplier->last_name;
        }

        $receiving_info = $this->receiving->get_info($receiving_id)->getRowArray();

        $current_employee_id = $this->employee->get_logged_in_employee_info()->person_id;
        $can_assign_employee = $this->employee->has_grant('employees', $current_employee_id);

        $data['employees'] = [];
        if ($can_assign_employee) {
            foreach ($this->employee->get_all()->getResult() as $employee) {
                $data['employees'][$employee->person_id] = $employee->first_name . ' ' . $employee->last_name;
            }
        } else {
            $stored_employee_id = $receiving_info['employee_id'];
            $stored_employee = $this->employee->getInfo($stored_employee_id);
            $data['employees'][$stored_employee_id] = $stored_employee->first_name . ' ' . $stored_employee->last_name;
        }

        $data['selected_supplier_name'] = !empty($receiving_info['supplier_id']) ? $receiving_info['company_name'] : '';
        $data['selected_supplier_id'] = $receiving_info['supplier_id'];
        $data['receiving_info'] = $receiving_info;
        $data['can_assign_employee'] = $can_assign_employee;

        return view('receivings/form', $data);
    }

    /**
     * Deletes an item from the current receiving. Used in app/Views/receivings/receiving.php
     *
     * @param $item_number
     * @return string
     * @noinspection PhpUnused
     */
    public function getDeleteItem($item_number): string
    {
        $this->receiving_lib->delete_item($item_number);

        return $this->_reload();
    }

    /**
     * @param int $receiving_id
     * @param bool $update_inventory
     * @return ResponseInterface
     * @throws ReflectionException
     */
    public function postDelete(int $receiving_id = -1, bool $update_inventory = true): ResponseInterface
    {
        $personId = $this->session->get('person_id');

        if (!$this->employee->has_grant('reports_receivings', $personId)) {
            return $this->response->setStatusCode(403)->setJSON(['success' => false, 'message' => lang('Receivings.cannot_be_deleted')]);
        }

        $employee_id = $this->employee->get_logged_in_employee_info()->person_id;
        $receiving_ids = $receiving_id == -1 ? $this->request->getPost('ids', FILTER_SANITIZE_NUMBER_INT) : [$receiving_id];
        foreach ((array)$receiving_ids as $receipt) if (\App\Libraries\PurchaseCosts::recorded((int)$receipt)) return $this->response->setJSON(['success'=>false,'message'=>'الفاتورة مرتبطة بتكاليف مخزون مرحّلة. استخدم مرتجع المشتريات.']);
        foreach((array)$receiving_ids as $receipt)if(\App\Libraries\StoreOps::one('SELECT receiving_id FROM @pbuy_fx WHERE receiving_id=?',[(int)$receipt]))return $this->response->setJSON(['success'=>false,'message'=>'لا تحذف فاتورة عملة مرحّلة.']);

        if(\App\Libraries\ReturnDesk::linked(true,(array)$receiving_ids))return $this->response->setJSON(['success'=>false,'message'=>'هذه الفاتورة مرتبطة بمرتجع معتمد. لا يمكن تعديلها أو حذفها.']);
            if ($this->receiving->delete_list($receiving_ids, $employee_id, $update_inventory)) {
            return $this->response->setJSON([
                'success' => true,
                'message' => lang('Receivings.successfully_deleted') . ' ' . count($receiving_ids) . ' ' . lang('Receivings.one_or_multiple'),
                'ids'     => $receiving_ids
            ]);
        } else {
            return $this->response->setJSON(['success' => false, 'message' => lang('Receivings.cannot_be_deleted')]);
        }
    }

    /**
     * Removes a supplier from a receiving. Used in app/Views/receivings/receiving.php
     *
     * @return string
     * @noinspection PhpUnused
     */
    public function getRemoveSupplier(): string
    {
        $this->receiving_lib->clear_reference();
        $this->receiving_lib->remove_supplier();

        return $this->_reload();
    }

    /**
     * Complete and finalize receiving.  Used in app/Views/receivings/receiving.php
     *
     * @return string
     * @throws ReflectionException
     * @noinspection PhpUnused
     */
    public function postComplete(): string
    {
        $guard=RegisterGuard::prepare(true,$this->receiving_lib,$this->request->getPost('checkout_key'));
        if($guard!=='')return $this->_reload(['error'=>$guard]);
        if($this->receiving_lib->get_mode()!=='receive')return $this->_reload(['error'=>'اختر المرتجع من الفاتورة أو النقل من شاشة التحويل.']);
        if(!$this->request->getPost('payment_type'))return $this->_reload(['error'=>'اختر وسيلة الدفع قبل الحفظ.']);
        if($this->receiving_lib->get_mode()!=='requisition'){
            foreach($this->receiving_lib->get_cart() as $r)if($r['quantity']<=0||$r['receiving_quantity']<0)return $this->_reload(['error'=>'استخدم زر إضافة مرتجع مشتريات واختر الفاتورة الأصلية.']);
        }

        $data = [];

        $data['cart'] = $this->receiving_lib->get_cart();
        $data['total'] = $this->receiving_lib->get_total();
        $data['transaction_time'] = to_datetime(time());
        $data['mode'] = $this->receiving_lib->get_mode();
        $data['comment'] = $this->receiving_lib->get_comment();
        $data['reference'] = $this->receiving_lib->get_reference();
        $data['payment_type'] = $this->request->getPost('payment_type', FILTER_SANITIZE_FULL_SPECIAL_CHARS);
        $data['amount_tendered'] = $this->request->getPost('amount_tendered') !== null && $this->request->getPost('amount_tendered') !== ''
            ? max(0, parse_decimals($this->request->getPost('amount_tendered'))) : 0;
        if($data['payment_type']===lang('Sales.due'))$data['amount_tendered']=0;
        $head=reset($data['cart']);
        if(!empty($head['buy_code'])){
            if($data['mode']!=='receive'||$this->receiving_lib->get_supplier()<=0||!\App\Libraries\StoreOps::permit((int)$this->employee->get_logged_in_employee_info()->person_id,'fx')||$data['total']<=0||!$data['payment_type'])
                return $this->_reload(['error'=>'راجع المورد والعملة وصلاحية التحصيل.']);
            foreach($data['cart'] as $row)if(($row['buy_code']??'')!==$head['buy_code']||$row['buy_rate']!==$head['buy_rate'])return $this->_reload(['error'=>'لا يمكن خلط عملات في فاتورة مورد واحدة.']);
            if($data['amount_tendered']>0&&bccomp((string)$data['amount_tendered'],(string)$data['total'],2)!==0)return $this->_reload(['error'=>'فاتورة المورد الأجنبية تُسدد بالكامل أو تسجل آجلة. اترك المدفوع فارغاً للسداد الكامل.']);
        }
        if ($data['payment_type']===lang('Sales.due') && $this->receiving_lib->get_supplier()<=0) return $this->_reload(['error'=>'اختر المورد لتسجيل الشراء الآجل.']);
        if ($data['payment_type'] !== null && $data['payment_type'] !== lang('Sales.due') && $data['amount_tendered'] <= 0) {
            $data['amount_tendered'] = abs($data['total']);
        }
        $data['show_stock_locations'] = $this->stock_location->showLocations('receivings');
        $data['stock_location'] = $this->receiving_lib->get_stock_source();
        if ($this->request->getPost('amount_tendered') !== null || $data['amount_tendered'] > 0) {
            $data['amount_change'] = to_currency($data['amount_tendered'] - $data['total']);
        }

        $employee_id = $this->employee->get_logged_in_employee_info()->person_id;
        $employee_info = $this->employee->getInfo($employee_id);
        $data['employee'] = $employee_info->first_name . ' ' . $employee_info->last_name;

        $supplier_id = $this->receiving_lib->get_supplier();
        if ($supplier_id != -1) {
            $supplier_info = $this->supplier->getInfo($supplier_id);
            $data['supplier'] = $supplier_info->company_name;
            $data['first_name'] = $supplier_info->first_name;
            $data['last_name'] = $supplier_info->last_name;
            $data['supplier_email'] = $supplier_info->email;
            $data['supplier_address'] = $supplier_info->address_1;
            if (!empty($supplier_info->zip) or !empty($supplier_info->city)) {
                $data['supplier_location'] = $supplier_info->zip . ' ' . $supplier_info->city;
            } else {
                $data['supplier_location'] = '';
            }
        }

        if($data['mode']==='receive' && $supplier_id>0 && $data['payment_type']!==null){
            $posted=$this->request->getPost('recv_reference',FILTER_SANITIZE_FULL_SPECIAL_CHARS);
            if(is_string($posted)){
                $data['reference']=trim($posted);
                $this->receiving_lib->set_reference($data['reference']);
            }
            if(trim($data['reference'])!==''){
                $dupe=\App\Libraries\StoreOps::one("SELECT r.receiving_id FROM @preceivings r WHERE r.supplier_id=? AND r.reference=? AND r.payment_type IS NOT NULL
                    AND EXISTS(SELECT 1 FROM @preceivings_items t WHERE t.receiving_id=r.receiving_id AND t.quantity_purchased>0 AND t.item_location=?) ORDER BY r.receiving_id DESC LIMIT 1",
                    [$supplier_id,$data['reference'],$data['stock_location']]);
                if($dupe){
                    $stamp=hash('sha256',serialize([$employee_id,$supplier_id,$dupe['receiving_id'],$data['reference'],$data['stock_location']]));
                    if($this->request->getPost('allow_repeated_reference')!==$stamp){
                        $repeatNotice = ['warning'=>'رقم مرجع المورد مستخدم في فاتورة أخرى. راجع المرجع والمبلغ قبل متابعة الحفظ.','repeatReference'=>$stamp];
                    }
                }
            }
        }
        $input = $this->request->getPost('freight') ?? [];
        if (!is_array($input)) return $this->_reload(['error'=>'بيانات المصاريف غير صالحة.']);
        try {
            $plan = \App\Libraries\PurchaseCosts::calculate($data['cart'],$input,$this->receiving_lib);
            if ($plan) {
                if (!\App\Libraries\StoreOps::permit((int)$employee_id,'freight'))
                    throw new \DomainException('لا تملك صلاحية إضافة مصاريف المشتريات.');
                $stamp = hash('sha256',serialize([$this->request->getPost('checkout_key'),$plan]));
                if ($this->request->getPost('review_costs') || $this->request->getPost('confirm_costs')!==$stamp) {
                    return $this->_reload(($repeatNotice ?? []) + ['costPlan'=>$plan,'costStamp'=>$stamp,
                        'warning'=>'راجع توزيع المصاريف وأكّد المبلغ ثم أتمم الفاتورة. لم يتم الحفظ بعد.']);
                }
            } elseif ($this->request->getPost('review_costs') || $this->request->getPost('confirm_costs')) {
                throw new \DomainException('أدخل المصاريف لمعاينة التوزيع. لم يتم حفظ الفاتورة.');
            }
        } catch (\DomainException $e) {
            return $this->_reload(['error'=>$e->getMessage()]);
        }
        if (isset($repeatNotice)) {
            return $this->_reload($repeatNotice + ($plan ? ['costPlan'=>$plan,'costStamp'=>$stamp] : []));
        }
        // SAVE receiving to database
        $data['receiving_id'] = 'RECV ' . $this->receiving->save_value($data['cart'], $supplier_id, $employee_id, $data['comment'], $data['reference'], $data['payment_type'], $data['amount_tendered'], $data['total'], $data['stock_location'], $plan);

        if(RegisterGuard::error()!=='')return $this->_reload(['error'=>RegisterGuard::error()]);
        if ($data['receiving_id'] == 'RECV -1') {
            return $this->_reload(['error'=>'تعذر حفظ الفاتورة. راجع المخزون وكميات المورد وتواريخ الدفعات.']);

        } else {
            RegisterGuard::finish(true);
            $this->receiving_lib->clear_all();
            $data['barcode'] = $this->barcode_lib->generate_receipt_barcode($data['receiving_id']);
        }

        $data['print_after_sale'] = $this->receiving_lib->is_print_after_sale();

        $view = view("receivings/receipt", $data);

        return $view;
    }

    /**
     * Complete a receiving requisition. Used in app/Views/receivings/receiving.php.
     *
     * @return string
     * @throws ReflectionException
     * @noinspection PhpUnused
     */
    public function postRequisitionComplete(): string
    {
        $lib=$this->receiving_lib;
        $issue=RegisterGuard::prepare(true,$lib,$this->request->getPost('checkout_key'));
        if($issue!=='')return $this->_reload(['error'=>$issue]);
        $actor=(int)session('person_id');
        $from=(int)$lib->get_stock_source();$to=(int)$lib->get_stock_destination();
        $note=(string)$this->request->getPost('comment');
        $names=$this->stock_location->get_allowed_locations('receivings');
        try{
            $records=RegisterGuard::transfer($lib,$actor,$note);
        }catch(\DomainException $e){
            return $this->_reload(['error'=>$e->getMessage()]);
        }catch(\Throwable $e){
            log_message('error','Stock transfer: '.$e->getMessage());
            return $this->_reload(['error'=>'تعذر تأكيد النقل. راجع سجل التحويلات قبل إعادة المحاولة.']);
        }
        RegisterGuard::finish(true);
        $lib->clear_all();
        return view('partial/transfer_note',['records'=>$records,'note'=>$note,'source'=>$names[$from]??$from,'target'=>$names[$to]??$to]);
    }


    /**
     * Gets the receipt for a receiving. Used in app/Views/receivings/form.php
     *
     * @param $receiving_id
     * @return string
     * @noinspection PhpUnused
     */
    public function getReceipt($receiving_id): ResponseInterface|string
    {
        $personId = $this->session->get('person_id');

        if (!$this->employee->has_grant('reports_receivings', $personId)) {
            return redirect()->to('no_access/receivings/reports_receivings');
        }

        if($this->receiving_lib->get_cart())return $this->_reload(['error'=>'أكمل الفاتورة الحالية قبل إعادة الطباعة.']);
        $receiving_info = $this->receiving->get_info($receiving_id)->getRowArray();
        $this->receiving_lib->copy_entire_receiving($receiving_id);
        $data['cart'] = $this->receiving_lib->get_cart();
        $data['total'] = $this->receiving_lib->get_total();
        $data['mode'] = $this->receiving_lib->get_mode();
        $data['transaction_time'] = to_datetime(strtotime($receiving_info['receiving_time']));
        $data['show_stock_locations'] = $this->stock_location->showLocations('receivings');
        $data['payment_type'] = $receiving_info['payment_type'];
        $data['reference'] = $this->receiving_lib->get_reference();
        $data['receiving_id'] = 'RECV ' . $receiving_id;
        $data['barcode'] = $this->barcode_lib->generate_receipt_barcode($data['receiving_id']);
        $employee_info = $this->employee->getInfo($receiving_info['employee_id']);
        $data['employee'] = $employee_info->first_name . ' ' . $employee_info->last_name;

        $supplier_id = $this->receiving_lib->get_supplier();
        if ($supplier_id != -1) {
            $supplier_info = $this->supplier->getInfo($supplier_id);
            $data['supplier'] = $supplier_info->company_name;
            $data['first_name'] = $supplier_info->first_name;
            $data['last_name'] = $supplier_info->last_name;
            $data['supplier_email'] = $supplier_info->email;
            $data['supplier_address'] = $supplier_info->address_1;
            if (!empty($supplier_info->zip) or !empty($supplier_info->city)) {
                $data['supplier_location'] = $supplier_info->zip . ' ' . $supplier_info->city;
            } else {
                $data['supplier_location'] = '';
            }
        }

        $data['print_after_sale'] = false;

        $view = view("receivings/receipt", $data);

        $this->receiving_lib->clear_all();

        return $view;
    }

    /**
     * @param array $data
     * @return string
     */
    private function _reload(array $data = []): string
    {
        $data['cart'] = $this->receiving_lib->get_cart();
        $data['modes'] = ['receive' => lang('Receivings.receiving'), 'return' => lang('Receivings.return')];
        $data['mode'] = $this->receiving_lib->get_mode();
        $data['stock_locations'] = $this->stock_location->get_allowed_locations('receivings');
        $data['show_stock_locations'] = count($data['stock_locations']) > 1;
        if ($data['show_stock_locations']) {
            if(\App\Libraries\StoreOps::permit((int)session('person_id'),'move'))$data['modes']['requisition'] = lang('Receivings.requisition');
            $data['stock_source'] = $this->receiving_lib->get_stock_source();
            $data['stock_destination'] = $this->receiving_lib->get_stock_destination();
        }

        $data['total'] = $this->receiving_lib->get_total();
        $data['items_module_allowed'] = $this->employee->has_grant('items', $this->employee->get_logged_in_employee_info()->person_id);
        $data['comment'] = $this->receiving_lib->get_comment();
        $data['reference'] = $this->receiving_lib->get_reference();
        $data['payment_options'] = $this->receiving->get_payment_options();
        $data['payment_options'][lang('Sales.due')]='آجل على حساب المورد';

        $supplier_id = $this->receiving_lib->get_supplier();

        if ($supplier_id != -1) {
            $supplier_info = $this->supplier->getInfo($supplier_id);
            $data['supplier'] = $supplier_info->company_name;
            $data['first_name'] = $supplier_info->first_name;
            $data['last_name'] = $supplier_info->last_name;
            $data['supplier_email'] = $supplier_info->email;
            $data['supplier_address'] = $supplier_info->address_1;
            if (!empty($supplier_info->zip) or !empty($supplier_info->city)) {
                $data['supplier_location'] = $supplier_info->zip . ' ' . $supplier_info->city;
            } else {
                $data['supplier_location'] = '';
            }
        }

        $data['print_after_sale'] = $this->receiving_lib->is_print_after_sale();

        $data['checkoutKey']=RegisterGuard::issue(true,$this->receiving_lib);
        $data['costDraft'] = $this->request->getPost('checkout_key') === $data['checkoutKey']
            ? $this->request->getPost() : [];
        return view("receivings/receiving", $data);
    }

    /**
     * @return ResponseInterface
     * @throws ReflectionException
     */
    public function postSave(int $receiving_id = -1): ResponseInterface
    {
        if (\App\Libraries\PurchaseCosts::recorded($receiving_id)) return $this->response->setJSON(['success'=>false,'message'=>'الفاتورة مرتبطة بتكاليف مخزون مرحّلة. استخدم مرتجع المشتريات.']);
        if(\App\Libraries\ReturnDesk::linked(true,(array)$receiving_id))return $this->response->setJSON(['success'=>false,'message'=>'هذه الفاتورة مرتبطة بمرتجع معتمد. لا يمكن تعديلها أو حذفها.']);
        $personId = $this->session->get('person_id');

        if (!$this->employee->has_grant('reports_receivings', $personId)) {
            return $this->response->setStatusCode(403)->setJSON(['success' => false, 'message' => lang('Receivings.not_authorized')]);
        }

        if(\App\Libraries\StoreOps::one('SELECT receiving_id FROM @pbuy_fx WHERE receiving_id=?',[$receiving_id]))return $this->response->setJSON(['success'=>false,'message'=>'الفاتورة مرتبطة بعملة ومورد.']);
        $newdate = $this->request->getPost('date', FILTER_SANITIZE_FULL_SPECIAL_CHARS);

        $date_formatter = date_create_from_format($this->config['dateformat'] . ' ' . $this->config['timeformat'], $newdate);
        $receiving_time = $date_formatter->format('Y-m-d H:i:s');

        $current_employee_id = $this->employee->get_logged_in_employee_info()->person_id;
        $submitted_employee_id = $this->request->getPost('employee_id', FILTER_SANITIZE_NUMBER_INT);

        if (!$this->employee->has_grant('employees', $current_employee_id)) {
            $existing_receiving = $this->receiving->get_info($receiving_id)->getRowArray();
            $employee_id = $existing_receiving['employee_id'];
        } else {
            $employee_id = $submitted_employee_id;
        }

        $receiving_data = [
            'receiving_time' => $receiving_time,
            'supplier_id'    => $this->request->getPost('supplier_id') ? $this->request->getPost('supplier_id', FILTER_SANITIZE_NUMBER_INT) : null,
            'employee_id'    => $employee_id,
            'comment'        => $this->request->getPost('comment', FILTER_SANITIZE_FULL_SPECIAL_CHARS),
            'reference'      => $this->request->getPost('reference') != '' ? $this->request->getPost('reference', FILTER_SANITIZE_FULL_SPECIAL_CHARS) : null
        ];

        $this->inventory->update('RECV ' . $receiving_id, ['trans_date' => $receiving_time]);
        if ($this->receiving->update($receiving_id, $receiving_data)) {
            return $this->response->setJSON([
                'success' => true,
                'message' => lang('Receivings.successfully_updated'),
                'id'      => $receiving_id
            ]);
        } else {
            return $this->response->setJSON([
                'success' => false,
                'message' => lang('Receivings.unsuccessfully_updated'),
                'id'      => $receiving_id
            ]);
        }
    }

    /**
     * Cancel an in-process receiving. Used in app/Views/receivings/receiving.php
     *
     * @return string
     * @noinspection PhpUnused
     */
    public function postCancelReceiving(): string
    {
        $this->receiving_lib->clear_all();

        return $this->_reload();
    }

    public function postReturnsdesk(): ResponseInterface
    {
        $res=$this->response->noCache();
        if(!$this->request->isAJAX()||$this->request->getMethod()!=='POST'||$this->request->getHeaderLine('Sec-Fetch-Site')==='cross-site'){
            return $res->setStatusCode(403)->setJSON(['ok'=>false,'message'=>'طلب غير مسموح.']);
        }
        try{
            $params=[];
            foreach(['op','q','offset','id','rows','token','method'] as $field){
                $value=$this->request->getPost($field);
                if($value!==null&&(!is_string($value)||strlen($value)>160000))throw new \DomainException('قيمة غير صالحة.');
                if($value!==null)$params[$field]=$value;
            }
            $desk=new \App\Libraries\ReturnDesk(true,(int)$this->session->get('person_id'),(int)$this->receiving_lib->get_stock_source());
            return $res->setJSON(['ok'=>true,'data'=>$desk->handle($params)]);
        }catch(\DomainException $e){return $res->setJSON(['ok'=>false,'message'=>$e->getMessage()]);}
        catch(\Throwable $e){
            log_message('error','Return desk: '.$e->getMessage());
            return $res->setJSON(['ok'=>false,'message'=>'تعذرت العملية. راجع صلاحية المخزن والفترة المحاسبية وسجل الحركات قبل المحاولة مجددًا.']);
        }
    }

    public function postUnitinfo(): ResponseInterface
    {
        return RegisterChoice::response($this->response,$this->request,true,(int)$this->receiving_lib->get_stock_source());
    }
}
