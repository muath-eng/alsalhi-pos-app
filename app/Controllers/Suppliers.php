<?php

namespace App\Controllers;

use App\Models\Supplier;
use CodeIgniter\HTTP\ResponseInterface;

class Suppliers extends Persons
{
    private Supplier $supplier;

    public function __construct()
    {
        parent::__construct('suppliers');
        $this->supplier = model(Supplier::class);
    }

    public function getIndex(): string
    {
        $data['table_headers'] = get_suppliers_manage_table_headers();
        return view('people/manage', $data);
    }

    public function getRow($row_id): ResponseInterface
    {
        $data_row = get_supplier_data_row($this->supplier->getInfo($row_id));
        $data_row['category'] = $this->supplier->get_category_name($data_row['category']);
        return $this->response->setJSON($data_row);
    }

    public function getSearch(): ResponseInterface
    {
        $search = $this->request->getGet('search');
        $limit = $this->request->getGet('limit', FILTER_SANITIZE_NUMBER_INT);
        $offset = $this->request->getGet('offset', FILTER_SANITIZE_NUMBER_INT);
        $sort = $this->sanitizeSortColumn(supplier_headers(), $this->request->getGet('sort', FILTER_SANITIZE_FULL_SPECIAL_CHARS), 'people.first_name');
        $order = $this->request->getGet('order', FILTER_SANITIZE_FULL_SPECIAL_CHARS);

        $suppliers = $this->supplier->search($search, $limit, $offset, $sort, $order);
        $total_rows = $this->supplier->get_found_rows($search);
        $data_rows = [];

        foreach ($suppliers->getResult() as $supplier) {
            $row = get_supplier_data_row($supplier);
            $row['category'] = $this->supplier->get_category_name($row['category']);
            $data_rows[] = $row;
        }

        return $this->response->setJSON(['total' => $total_rows, 'rows' => $data_rows]);
    }

    public function getSuggest(): ResponseInterface
    {
        // Keep the default suggestion limit and include name/phone matching.
        $options=[];
        foreach($this->supplier->get_search_suggestions((string)$this->request->getGet('term')) as $option){
            if(trim((string)$option['label'])!=='') $options[$option['value']] ??= $option;
        }
        return $this->response->setJSON(array_values($options));
    }

    public function suggest_search(): ResponseInterface
    {
        return $this->response->setJSON($this->supplier->get_search_suggestions($this->request->getPost('term'), false));
    }

    public function getView(int $supplier_id = NEW_ENTRY): string
    {
        $info = $this->supplier->getInfo($supplier_id);
        $data['person_info'] = $info;
        return view('suppliers/form', $data);
    }

    public function postSave(int $supplier_id = NEW_ENTRY): ResponseInterface
    {
        $supplier_name = trim((string) $this->request->getPost('company_name', FILTER_SANITIZE_FULL_SPECIAL_CHARS));
        $phone_number = trim((string) $this->request->getPost('phone_number', FILTER_SANITIZE_FULL_SPECIAL_CHARS));

        if ($supplier_name === '') {
            return $this->response->setJSON([
                'success' => false,
                'message' => lang('Suppliers.company_name_required'),
                'id' => $supplier_id
            ]);
        }

        // Keep the database's existing people/suppliers relationship intact.
        // The supplier's single display name is stored in company_name and first_name.
        $person_data = [
            'first_name' => $supplier_name,
            'last_name' => '',
            'phone_number' => $phone_number
        ];

        $supplier_data = [
            'company_name' => $supplier_name,
            'agency_name' => '',
            'category' => GOODS_SUPPLIER,
            'account_number' => null,
            'tax_id' => 0
        ];

        if ($this->supplier->save_supplier($person_data, $supplier_data, $supplier_id)) {
            $message = $supplier_id == NEW_ENTRY
                ? lang('Suppliers.successful_adding')
                : lang('Suppliers.successful_updating');

            return $this->response->setJSON([
                'success' => true,
                'message' => $message . ' ' . $supplier_name,
                'id' => $supplier_id == NEW_ENTRY ? $supplier_data['person_id'] : $supplier_id
            ]);
        }

        return $this->response->setJSON([
            'success' => false,
            'message' => lang('Suppliers.error_adding_updating') . ' ' . $supplier_name,
            'id' => $supplier_id
        ]);
    }

    public function postDelete(): ResponseInterface
    {
        $suppliers_to_delete = $this->request->getPost('ids', FILTER_SANITIZE_NUMBER_INT);

        if ($this->supplier->delete_list($suppliers_to_delete)) {
            return $this->response->setJSON([
                'success' => true,
                'message' => lang('Suppliers.successful_deleted') . ' ' . count($suppliers_to_delete) . ' ' . lang('Suppliers.one_or_multiple')
            ]);
        }

        return $this->response->setJSON(['success' => false, 'message' => lang('Suppliers.cannot_be_deleted')]);
    }
}
