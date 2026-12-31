function Install-PeriodGuards($mysql,$options,$database){
    if($database -notmatch '^(ospos(_[0-9]+)?|markettest[a-f0-9]+)$'){throw 'Invalid database'}
    $fields=@{sales='sale_time';receivings='receiving_time';expenses='date';account_ledger='transaction_date';market_journal='day_key';ops_journal='posted';inventory='trans_date';ops_events='moment';pro_moves='moment';sales_items='sale';sales_payments='sale';sales_items_taxes='sale';receivings_items='purchase';ops_returns='refund'}
    $script="DELIMITER //"+[Environment]::NewLine
    foreach($table in $fields.Keys){
        $field=$fields[$table]
        foreach($action in 'INSERT','UPDATE','DELETE'){
            $checks=@()
            foreach($side in 'OLD','NEW'){
                if(($action -eq 'INSERT' -and $side -eq 'OLD') -or ($action -eq 'DELETE' -and $side -eq 'NEW')){continue}
                $expr="$side.$field"
                if($field -eq 'sale'){$expr="(SELECT sale_time FROM ospos_sales WHERE sale_id=$side.sale_id)"}
                if($field -eq 'refund'){$expr="(SELECT sale_time FROM ospos_sales WHERE sale_id=$side.refund)"}
                if($field -eq 'purchase'){$expr="(SELECT receiving_time FROM ospos_receivings WHERE receiving_id=$side.receiving_id)"}
                $checks+="DATE($expr)<=cutoff"
            }
            $predicate=$checks -join ' OR '
            $script+="CREATE TRIGGER IF NOT EXISTS pro_guard_$($table)_$action BEFORE $action ON ospos_$table FOR EACH ROW BEGIN DECLARE cutoff DATE; SELECT MAX(until_day) INTO cutoff FROM ospos_pro_locks; IF cutoff IS NOT NULL AND ($predicate) THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Closed financial period'; END IF; END//"+[Environment]::NewLine
        }
    }
    $script | & $mysql @options $database
    if($LASTEXITCODE){throw 'Period guards were not installed'}
}
