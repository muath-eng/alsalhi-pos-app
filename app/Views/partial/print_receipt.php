<?php
/**
 * @var string $selected_printer
 * @var bool $print_after_sale
 * @var array $config
 */
?>

<script type="text/javascript">
    (() => {
        const picker=document.createElement('label');
        picker.className='print_hide';
        picker.dir='rtl';
        picker.style.cssText='display:inline-block;margin:6px;color:#183544';
        picker.innerHTML='ورق الطباعة <select id="paper-mm" style="padding:6px"><option value="auto">حسب القالب</option><option value="58">حراري 58 ملم</option><option value="80">حراري 80 ملم</option><option value="A4">A4</option></select>';
        const select=picker.querySelector('select'), css=document.createElement('style');
        document.head.append(css);
        function apply(){
            const size=select.value;
            const width=({58:'48mm',80:'72mm',A4:'188mm'})[size];
            css.textContent='@media print{.print_hide{display:none!important}}';
            if(!width)return;
            css.textContent+='@page{size:'+(size==='A4'?'A4 portrait':'auto')+';margin:'+(size==='A4'?'10mm':'0')+'} @media print{'+
            'html,body{min-width:0!important;margin:0!important;padding:0!important} #receipt_wrapper,#receipt_wrapper_58,.receipt_wrapper_58{box-sizing:border-box!important;width:'+width+'!important;max-width:100%!important;min-width:0!important;margin:auto!important;padding:0!important}'+
            '#receipt_wrapper table,#receipt_wrapper_58 table{width:100%!important;table-layout:fixed}#receipt_wrapper td,#receipt_wrapper th,#receipt_wrapper_58 td,#receipt_wrapper_58 th,.sold-name,.sold-qty,.total-value{white-space:normal!important;overflow-wrap:anywhere!important;font-size:'+(size==='58'?'8pt':size==='80'?'10pt':'11pt')+'!important}#receipt_wrapper img,#receipt_wrapper_58 img{max-width:100%!important}tr{break-inside:avoid}}';
        }
        try{select.value=localStorage.getItem('pos-paper-width')||'auto'}catch{}
        select.onchange=()=>{apply();try{localStorage.setItem('pos-paper-width',select.value)}catch{}};
        apply();
        document.addEventListener('DOMContentLoaded',()=>{
            const bar=document.getElementById('control_buttons');
            if(bar)bar.prepend(picker);
            document.head.append(css);
        });
    })();
    function printdoc() {
        // Install Firefox addon in order to use this plugin
        if (window.jsPrintSetup) {
            // Set top margins in millimeters
            jsPrintSetup.setOption('marginTop', '<?= $config['print_top_margin'] ?>');
            jsPrintSetup.setOption('marginLeft', '<?= $config['print_left_margin'] ?>');
            jsPrintSetup.setOption('marginBottom', '<?= $config['print_bottom_margin'] ?>');
            jsPrintSetup.setOption('marginRight', '<?= $config['print_right_margin'] ?>');

            <?php if (!$config['print_header']) { ?>
                // Set page header
                jsPrintSetup.setOption('headerStrLeft', '');
                jsPrintSetup.setOption('headerStrCenter', '');
                jsPrintSetup.setOption('headerStrRight', '');
            <?php } ?>
            <?php if (!$config['print_footer']) { ?>
                // Set empty page footer
                jsPrintSetup.setOption('footerStrLeft', '');
                jsPrintSetup.setOption('footerStrCenter', '');
                jsPrintSetup.setOption('footerStrRight', '');
            <?php } ?>

            const printers = jsPrintSetup.getPrintersList().split(',');
            // Get right printer here..
            for (const index in printers) {
                const default_ticket_printer = window.localStorage && localStorage['<?= esc($selected_printer, 'js') ?>'];
                const selected_printer = printers[index];
                if (selected_printer == default_ticket_printer) {
                    // Select Epson label printer
                    jsPrintSetup.setPrinter(selected_printer);
                    // Clears user preferences always silent print value
                    // to enable using 'printSilent' option
                    jsPrintSetup.clearSilentPrint();
                    <?php if (!$config['print_silently']) { ?>
                        // Suppress print dialog (for this context only)
                        jsPrintSetup.setOption('printSilent', 1);
                    <?php } ?>
                    // Do Print
                    // When print is submitted it is executed asynchronous and
                    // script flow continues after print independently of completetion of print process!
                    jsPrintSetup.print();
                }
            }
        } else {
            window.print();
        }
    }

    <?php if ($print_after_sale) { ?>
        $(window).on('load', (function() {
            // Executes when complete page is fully loaded, including all frames, objects and images
            printdoc();

            // After a delay, return to sales view
            setTimeout(function() {
                window.location.href = "<?= site_url('sales') ?>";
            }, <?= $config['print_delay_autoreturn'] * 1000 ?>);
        }));

    <?php } ?>
</script>
