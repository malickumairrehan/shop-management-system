<?php
require_once(dirname(__DIR__, 2) . '/modules/services/ReportService.php');

if(!has_permission('reports.analytics') && !has_permission('reports.view')){
    exit('<div class="alert alert-danger">You are not authorized to view reports.</div>');
}

$date_from = isset($_GET['date_from']) && $_GET['date_from'] ? $_GET['date_from'] : date('Y-m-01');
$date_to = isset($_GET['date_to']) && $_GET['date_to'] ? $_GET['date_to'] : date('Y-m-d');
$report_service = new ReportService($conn);
$dashboard = $report_service->dashboard($date_from, $date_to);
$summary = $dashboard['summary'];
$top_products = $dashboard['top_products'];
$staff_performance = $dashboard['staff_performance'];
$store_comparison = $dashboard['store_comparison'];
$sales_trends = $dashboard['sales_trends'];

$max_sales_trend = 0;
foreach($sales_trends as $trend){
    $max_sales_trend = max($max_sales_trend, (float) $trend['total_sales']);
}
$max_store_revenue = 0;
foreach($store_comparison as $store){
    $max_store_revenue = max($max_store_revenue, (float) $store['revenue']);
}
?>
<section class="page-section">
    <div class="page-hero">
        <h2>Reporting & Analytics</h2>
        <p>Monitor revenue, profitability, store performance, and product momentum from a responsive reporting workspace.</p>
    </div>

    <div class="surface-panel">
        <div class="surface-panel-header">
            <div>
                <h3 class="mb-1">Report Filters</h3>
                <p class="text-muted mb-0">Filter operational metrics by date range and export the result set when needed.</p>
            </div>
            <div class="page-toolbar-actions">
                <button class="btn btn-dark btn-sm" type="button" id="print-report">Print / PDF</button>
                <a class="btn btn-success btn-sm" href="./api/index.php?module=reports&action=export_csv&date_from=<?php echo urlencode($date_from) ?>&date_to=<?php echo urlencode($date_to) ?>">Export CSV</a>
            </div>
        </div>
        <div class="surface-panel-body">
            <div class="page-toolbar page-toolbar-filters">
                <div class="row g-3 w-100">
                    <div class="col-md-4">
                        <label class="form-label">Date From</label>
                        <input type="date" id="report_date_from" class="form-control" value="<?php echo htmlspecialchars($date_from) ?>">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Date To</label>
                        <input type="date" id="report_date_to" class="form-control" value="<?php echo htmlspecialchars($date_to) ?>">
                    </div>
                    <div class="col-md-4 d-flex align-items-end">
                        <button class="btn btn-primary w-100" type="button" id="apply-report-filter">Apply Filter</button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="dashboard-grid">
        <div class="stat-card">
            <div class="card-body">
                <div class="stat-icon"><i class="fa-solid fa-sack-dollar"></i></div>
                <div>
                    <div class="stat-label">Revenue</div>
                    <div class="stat-value"><?php echo format_num($summary['revenue'], 2) ?></div>
                </div>
            </div>
        </div>
        <div class="stat-card">
            <div class="card-body">
                <div class="stat-icon"><i class="fa-solid fa-file-invoice-dollar"></i></div>
                <div>
                    <div class="stat-label">Expenses</div>
                    <div class="stat-value"><?php echo format_num($summary['expenses'], 2) ?></div>
                </div>
            </div>
        </div>
        <div class="stat-card">
            <div class="card-body">
                <div class="stat-icon"><i class="fa-solid fa-chart-simple"></i></div>
                <div>
                    <div class="stat-label">Estimated Profit</div>
                    <div class="stat-value"><?php echo format_num($summary['profit'], 2) ?></div>
                </div>
            </div>
        </div>
        <div class="stat-card">
            <div class="card-body">
                <div class="stat-icon"><i class="fa-solid fa-arrow-trend-up"></i></div>
                <div>
                    <div class="stat-label">Transactions</div>
                    <div class="stat-value"><?php echo format_num($summary['transactions']) ?></div>
                </div>
            </div>
        </div>
    </div>

    <div class="analytics-grid split-layout--wide">
        <div class="surface-panel">
            <div class="surface-panel-header">
                <h3 class="mb-0">Sales Trend</h3>
            </div>
            <div class="surface-panel-body">
                <?php if(empty($sales_trends)): ?>
                <div class="empty-state">No sales data found for the selected range.</div>
                <?php else: ?>
                <div class="trend-chart">
                    <?php foreach($sales_trends as $trend): ?>
                    <?php $height = $max_sales_trend > 0 ? max(8, round(((float) $trend['total_sales'] / $max_sales_trend) * 180)) : 8; ?>
                    <div class="trend-bar-wrap">
                        <div class="trend-bar" style="height: <?php echo $height ?>px" title="<?php echo htmlspecialchars($trend['sales_date']) ?>: <?php echo format_num($trend['total_sales'], 2) ?>"></div>
                        <div class="trend-label"><?php echo date('m/d', strtotime($trend['sales_date'])) ?></div>
                    </div>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>
            </div>
        </div>

        <div class="surface-panel">
            <div class="surface-panel-header">
                <h3 class="mb-0">Revenue vs Expenses</h3>
            </div>
            <div class="surface-panel-body">
                <?php
                $rev_plus_exp = max(1, (float) $summary['revenue'] + (float) $summary['expenses']);
                $revenue_width = round(((float) $summary['revenue'] / $rev_plus_exp) * 100, 2);
                $expense_width = round(((float) $summary['expenses'] / $rev_plus_exp) * 100, 2);
                ?>
                <div class="mb-3">
                    <div class="d-flex justify-content-between small mb-1"><span>Revenue</span><span><?php echo format_num($summary['revenue'], 2) ?></span></div>
                    <div class="metric-track"><div class="metric-fill bg-primary" style="width: <?php echo $revenue_width ?>%"></div></div>
                </div>
                <div class="mb-3">
                    <div class="d-flex justify-content-between small mb-1"><span>Expenses</span><span><?php echo format_num($summary['expenses'], 2) ?></span></div>
                    <div class="metric-track"><div class="metric-fill bg-warning" style="width: <?php echo $expense_width ?>%"></div></div>
                </div>
                <div class="mt-4">
                    <div class="small text-muted mb-2">Sample Profit Query</div>
                    <pre class="bg-light p-3 border rounded-3 small mb-0" style="white-space: pre-wrap;"><?php echo htmlspecialchars($report_service->sampleProfitQuery()) ?></pre>
                </div>
            </div>
        </div>
    </div>

    <div class="page-grid-two">
        <div class="surface-panel">
            <div class="surface-panel-header">
                <h3 class="mb-0">Top-Selling Products</h3>
            </div>
            <div class="surface-panel-body">
                <div class="table-shell table-responsive-stack">
                    <table class="table table-sm table-bordered mb-0">
                        <thead><tr><th>Product</th><th>Qty Sold</th><th>Sales</th></tr></thead>
                        <tbody>
                        <?php if(empty($top_products)): ?>
                            <tr><td data-label="Status" colspan="3" class="text-center">No product sales found.</td></tr>
                        <?php else: ?>
                        <?php foreach($top_products as $product): ?>
                            <tr>
                                <td data-label="Product">
                                    <?php echo htmlspecialchars($product['name']) ?>
                                    <?php if(setting_enabled($conn, 'enable_urdu_font') && !empty(trim((string) $product['name_urdu']))): ?>
                                    <div class="small urdu-font rtl-text"><?php echo htmlspecialchars($product['name_urdu']) ?></div>
                                    <?php endif; ?>
                                </td>
                                <td data-label="Qty Sold" class="text-end"><?php echo format_num($product['total_qty']) ?></td>
                                <td data-label="Sales" class="text-end"><?php echo format_num($product['total_sales'], 2) ?></td>
                            </tr>
                        <?php endforeach; ?>
                        <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="surface-panel">
            <div class="surface-panel-header">
                <h3 class="mb-0">Store Comparison</h3>
            </div>
            <div class="surface-panel-body">
                <?php if(empty($store_comparison)): ?>
                <div class="empty-state">No store data available.</div>
                <?php else: ?>
                <?php foreach($store_comparison as $store): ?>
                <?php $width = $max_store_revenue > 0 ? round(((float) $store['revenue'] / $max_store_revenue) * 100, 2) : 0; ?>
                <div class="mb-3">
                    <div class="d-flex justify-content-between small mb-1">
                        <span><?php echo htmlspecialchars($store['store_name']) ?></span>
                        <span><?php echo format_num($store['revenue'], 2) ?></span>
                    </div>
                    <div class="metric-track"><div class="metric-fill bg-success" style="width: <?php echo $width ?>%"></div></div>
                    <div class="small text-muted mt-1"><?php echo format_num($store['total_transactions']) ?> transactions</div>
                </div>
                <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <div class="surface-panel">
        <div class="surface-panel-header">
            <h3 class="mb-0">Staff Performance</h3>
        </div>
        <div class="surface-panel-body">
            <div class="table-shell table-responsive-stack">
                <table class="table table-bordered table-striped mb-0">
                    <thead><tr><th>Staff</th><th>Transactions</th><th>Sales Amount</th></tr></thead>
                    <tbody>
                    <?php if(empty($staff_performance)): ?>
                        <tr><td data-label="Status" colspan="3" class="text-center">No staff performance records found.</td></tr>
                    <?php else: ?>
                    <?php foreach($staff_performance as $staff): ?>
                        <tr>
                            <td data-label="Staff"><?php echo htmlspecialchars($staff['staff_name'] ?: 'N/A') ?></td>
                            <td data-label="Transactions" class="text-end"><?php echo format_num($staff['total_transactions']) ?></td>
                            <td data-label="Sales Amount" class="text-end"><?php echo format_num($staff['sales_amount'], 2) ?></td>
                        </tr>
                    <?php endforeach; ?>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</section>

<script>
$(function(){
    $('#apply-report-filter').click(function(){
        location.href = './?page=reports&date_from=' + $('#report_date_from').val() + '&date_to=' + $('#report_date_to').val();
    })
    $('#print-report').click(function(){
        var head = $('head').clone()
        var content = $('.page-section').first().clone()
        content.find('#apply-report-filter').remove()
        content.find('#print-report').remove()
        content.find('a.btn-success').remove()
        var printWindow = window.open('', '', 'width=1100,height=800')
        printWindow.document.write(head.html())
        printWindow.document.write('<body><div class="container py-3">' + content.prop('outerHTML') + '</div></body>')
        printWindow.document.close()
        setTimeout(function(){
            printWindow.print()
        }, 250)
    })
})
</script>
