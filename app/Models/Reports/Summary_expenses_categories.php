<?php

namespace App\Models\Reports;

use Config\OSPOS;

class Summary_expenses_categories extends Summary_report
{
    /**
     * @return array[]
     */
    protected function _get_data_columns(): array
    {
        return [
            ['category_name'    => lang('Reports.expenses_category')],
            ['count'            => lang('Reports.count')],
            ['total_amount'     => lang('Reports.expenses_amount'), 'sorter' => 'number_sorter'],
            ['total_tax_amount' => lang('Reports.expenses_tax_amount'), 'sorter' => 'number_sorter']
        ];
    }

    /**
     * @param array $inputs
     * @return array
     */
    public function getData(array $inputs): array
    {
        $config = config(OSPOS::class)->settings;

        $builder = $this->db->table('expenses AS expenses');
        $mainCategory = 'COALESCE(parent_categories.category_name, expense_categories.category_name)';
        $builder->select($mainCategory . ' AS main_category_name, expense_categories.category_name AS subcategory_name, MAX(parent_categories.expense_category_id) AS parent_category_id, COUNT(expenses.expense_id) AS count, SUM(expenses.amount) AS total_amount, SUM(expenses.tax_amount) AS total_tax_amount', false);
        $builder->join('expense_categories AS expense_categories', 'expense_categories.expense_category_id = expenses.expense_category_id', 'LEFT');
        $builder->join('expense_categories AS parent_categories', 'parent_categories.expense_category_id = expense_categories.parent_id', 'LEFT');

        if (empty($config['date_or_time_format'])) {
            $builder->where('DATE(expenses.date) BETWEEN ' . $this->db->escape($inputs['start_date']) . ' AND ' . $this->db->escape($inputs['end_date']));
        } else {
            $builder->where('expenses.date BETWEEN ' . $this->db->escape(rawurldecode($inputs['start_date'])) . ' AND ' . $this->db->escape(rawurldecode($inputs['end_date'])));
        }

        $builder->where('expenses.deleted', 0);

        $builder->groupBy('main_category_name, subcategory_name WITH ROLLUP', false);
        $builder->orderBy('main_category_name, subcategory_name', 'ASC', false);

        $rows = $builder->get()->getResultArray();
        $reportRows = [];

        foreach ($rows as $row) {
            if ($row['main_category_name'] === null) {
                continue;
            }

            if ($row['subcategory_name'] === null) {
                if ($row['parent_category_id'] === null) {
                    continue;
                }

                $row['category_name'] = $row['main_category_name'] . ' — ' . lang('Expenses_categories.category_total');
            } elseif ($row['subcategory_name'] === $row['main_category_name']) {
                $row['category_name'] = $row['main_category_name'];
            } else {
                $row['category_name'] = $row['main_category_name'] . ' / ' . $row['subcategory_name'];
            }

            $reportRows[] = $row;
        }

        return $reportRows;
    }

    /**
     * @param array $inputs
     * @return array
     */
    public function getSummaryData(array $inputs): array
    {
        $config = config(OSPOS::class)->settings;

        $builder = $this->db->table('expenses AS expenses');
        $builder->select('SUM(expenses.amount) AS expenses_total_amount, SUM(expenses.tax_amount) AS expenses_total_tax_amount');

        if (empty($config['date_or_time_format'])) {
            $builder->where('DATE(expenses.date) BETWEEN ' . $this->db->escape($inputs['start_date']) . ' AND ' . $this->db->escape($inputs['end_date']));
        } else {
            $builder->where('expenses.date BETWEEN ' . $this->db->escape(rawurldecode($inputs['start_date'])) . ' AND ' . $this->db->escape(rawurldecode($inputs['end_date'])));
        }

        $builder->where('expenses.deleted', 0);

        return $builder->get()->getRowArray();
    }
}
