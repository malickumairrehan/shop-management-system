<?php
require_once(__DIR__ . '/BaseService.php');

class ReportService extends BaseService {
    public function dashboard($date_from, $date_to){
        $summary = $this->fetchOne("
            SELECT
                COALESCE(SUM(total), 0) as revenue,
                COALESCE(SUM(discount_amount), 0) as discounts,
                COUNT(*) as transactions
            FROM transaction_list
            WHERE DATE(date_added) BETWEEN ? AND ?
        ", 'ss', array($date_from, $date_to));

        $expenses = $this->fetchOne("
            SELECT COALESCE(SUM(total_amount), 0) as expenses
            FROM purchase_orders
            WHERE order_date BETWEEN ? AND ?
              AND status IN ('approved','received','completed')
        ", 'ss', array($date_from, $date_to));

        $top_products = $this->fetchAll("
            SELECT p.name, p.name_urdu, SUM(ti.quantity) as total_qty, SUM(ti.quantity * ti.price) as total_sales
            FROM transaction_items ti
            INNER JOIN transaction_list tl ON tl.transaction_id = ti.transaction_id
            INNER JOIN product_list p ON p.product_id = ti.product_id
            WHERE DATE(tl.date_added) BETWEEN ? AND ?
            GROUP BY p.product_id
            ORDER BY total_qty DESC
            LIMIT 10
        ", 'ss', array($date_from, $date_to));

        $staff_performance = $this->fetchAll("
            SELECT ul.fullname as staff_name, COUNT(tl.transaction_id) as total_transactions, COALESCE(SUM(tl.total), 0) as sales_amount
            FROM transaction_list tl
            LEFT JOIN user_list ul ON ul.user_id = tl.user_id
            WHERE DATE(tl.date_added) BETWEEN ? AND ?
            GROUP BY tl.user_id
            ORDER BY sales_amount DESC
        ", 'ss', array($date_from, $date_to));

        $store_comparison = $this->fetchAll("
            SELECT s.name as store_name, COUNT(tl.transaction_id) as total_transactions, COALESCE(SUM(tl.total), 0) as revenue
            FROM stores s
            LEFT JOIN transaction_list tl ON tl.store_id = s.store_id AND DATE(tl.date_added) BETWEEN ? AND ?
            GROUP BY s.store_id
            ORDER BY revenue DESC
        ", 'ss', array($date_from, $date_to));

        $sales_trends = $this->fetchAll("
            SELECT DATE(date_added) as sales_date, COALESCE(SUM(total), 0) as total_sales
            FROM transaction_list
            WHERE DATE(date_added) BETWEEN ? AND ?
            GROUP BY DATE(date_added)
            ORDER BY sales_date ASC
        ", 'ss', array($date_from, $date_to));

        return array(
            'summary' => array(
                'revenue' => $summary ? (double) $summary['revenue'] : 0,
                'discounts' => $summary ? (double) $summary['discounts'] : 0,
                'transactions' => $summary ? (int) $summary['transactions'] : 0,
                'expenses' => $expenses ? (double) $expenses['expenses'] : 0,
                'profit' => ($summary ? (double) $summary['revenue'] : 0) - ($expenses ? (double) $expenses['expenses'] : 0)
            ),
            'top_products' => $top_products,
            'staff_performance' => $staff_performance,
            'store_comparison' => $store_comparison,
            'sales_trends' => $sales_trends
        );
    }

    public function exportCsv($date_from, $date_to){
        $rows = $this->fetchAll("
            SELECT DATE(tl.date_added) as sales_date, tl.receipt_no, tl.total, tl.discount_amount, c.name as customer_name, s.name as store_name, u.fullname as staff_name
            FROM transaction_list tl
            LEFT JOIN customers c ON c.customer_id = tl.customer_id
            LEFT JOIN stores s ON s.store_id = tl.store_id
            LEFT JOIN user_list u ON u.user_id = tl.user_id
            WHERE DATE(tl.date_added) BETWEEN ? AND ?
            ORDER BY tl.date_added DESC
        ", 'ss', array($date_from, $date_to));

        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="sales_report_' . $date_from . '_to_' . $date_to . '.csv"');
        $output = fopen('php://output', 'w');
        fputcsv($output, array('Date', 'Receipt No', 'Total', 'Discount', 'Customer', 'Store', 'Staff'));
        foreach($rows as $row){
            fputcsv($output, array($row['sales_date'], $row['receipt_no'], $row['total'], $row['discount_amount'], $row['customer_name'], $row['store_name'], $row['staff_name']));
        }
        fclose($output);
        exit;
    }

    public function sampleProfitQuery(){
        return "SELECT DATE(tl.date_added) AS sales_date, SUM(ti.quantity * (ti.price - p.cost)) AS gross_profit
FROM transaction_items ti
INNER JOIN transaction_list tl ON tl.transaction_id = ti.transaction_id
INNER JOIN product_list p ON p.product_id = ti.product_id
WHERE DATE(tl.date_added) BETWEEN :date_from AND :date_to
GROUP BY DATE(tl.date_added)
ORDER BY sales_date ASC;";
    }
}
