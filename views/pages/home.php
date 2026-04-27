<?php
$category = $conn->query("SELECT count(category_id) as `count` FROM `category_list` where delete_flag = 0 ")->fetch_array()['count'];
$product = $conn->query("SELECT count(product_id) as `count` FROM `product_list` where delete_flag = 0 ")->fetch_array()['count'];

$stock = 0;
$stock_query = $conn->query("SELECT * FROM `stock_list` where product_id in (SELECT product_id FROM `product_list` where delete_flag = 0) and unix_timestamp(CONCAT(`expiry_date`)) >= unix_timestamp(CURRENT_TIMESTAMP) ");
while($row = $stock_query->fetch_assoc()):
    $stock_in = $conn->query("SELECT sum(quantity) as `total` FROM `stock_list` where unix_timestamp(CONCAT(`expiry_date`, ' 23:59:59')) >= unix_timestamp(CURRENT_TIMESTAMP) and product_id = '{$row['product_id']}' ")->fetch_array()['total'];
    $stock_out = $conn->query("SELECT sum(quantity) as `total` FROM `transaction_items` where product_id = '{$row['product_id']}' ")->fetch_array()['total'];
    $stock_in = $stock_in > 0 ? $stock_in : 0;
    $stock_out = $stock_out > 0 ? $stock_out : 0;
    $qty = $stock_in - $stock_out;
    $qty = $qty > 0 ? $qty : 0;
    $stock += $qty;
endwhile;

$sales_filter = can_view_report_scope('all') ? "" : " and user_id = '".(int) $_SESSION['user_id']."' ";
$sales = $conn->query("SELECT sum(total) as `total` FROM `transaction_list` where date(date_added) = date(CURRENT_TIMESTAMP) {$sales_filter}")->fetch_array()[0];
?>
<section class="page-section">
    <div class="page-hero">
        <h2>Command center for daily shop operations</h2>
        <p>Track inventory, monitor sales, and jump into the next task quickly from one responsive dashboard.</p>
    </div>

    <div class="dashboard-grid">
        <div class="stat-card">
            <div class="card-body">
                <div class="stat-icon"><i class="fa fa-th-list"></i></div>
                <div>
                    <div class="stat-label">Categories</div>
                    <div class="stat-value"><?php echo $category > 0 ? format_num($category) : 0 ?></div>
                </div>
            </div>
        </div>
        <div class="stat-card">
            <div class="card-body">
                <div class="stat-icon"><i class="fas fa-shopping-bag"></i></div>
                <div>
                    <div class="stat-label">Products</div>
                    <div class="stat-value"><?php echo $product > 0 ? format_num($product) : 0 ?></div>
                </div>
            </div>
        </div>
        <div class="stat-card">
            <div class="card-body">
                <div class="stat-icon"><i class="fa fa-file-alt"></i></div>
                <div>
                    <div class="stat-label">Available Stock</div>
                    <div class="stat-value"><?php echo $stock > 0 ? format_num($stock) : 0 ?></div>
                </div>
            </div>
        </div>
        <div class="stat-card">
            <div class="card-body">
                <div class="stat-icon"><i class="fa fa-coins"></i></div>
                <div>
                    <div class="stat-label">Today's Sales</div>
                    <div class="stat-value"><?php echo $sales > 0 ? format_num($sales) : 0 ?></div>
                </div>
            </div>
        </div>
    </div>

    <div class="surface-panel">
        <div class="surface-panel-header">
            <div>
                <h3 class="mb-1">Stock Available</h3>
                <p class="text-muted mb-0">Fast overview of inventory levels with quick restock access.</p>
            </div>
        </div>
        <div class="surface-panel-body">
            <div class="table-shell table-responsive-stack">
                <table class="table table-striped table-hover" id="inventory">
                    <thead>
                        <tr>
                            <th>Category</th>
                            <th>Product Code</th>
                            <th>Product Name</th>
                            <th>Available Quantity</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        $sql = "SELECT p.*,c.name as cname FROM `product_list` p inner join `category_list` c on p.category_id = c.category_id where p.status = 1 and p.delete_flag = 0 order by `name` asc";
                        $qry = $conn->query($sql);
                        while($row = $qry->fetch_assoc()):
                            $stock_in = $conn->query("SELECT sum(quantity) as `total` FROM `stock_list` where unix_timestamp(CONCAT(`expiry_date`, ' 23:59:59')) >= unix_timestamp(CURRENT_TIMESTAMP) and product_id = '{$row['product_id']}' ")->fetch_array()['total'];
                            $stock_out = $conn->query("SELECT sum(quantity) as `total` FROM `transaction_items` where product_id = '{$row['product_id']}' ")->fetch_array()['total'];
                            $stock_in = $stock_in > 0 ? $stock_in : 0;
                            $stock_out = $stock_out > 0 ? $stock_out : 0;
                            $qty = $stock_in - $stock_out;
                            $qty = $qty > 0 ? $qty : 0;
                        ?>
                        <tr class="<?php echo $qty < 50 ? 'bg-danger bg-opacity-25' : '' ?>">
                            <td data-label="Category"><?php echo $row['cname'] ?></td>
                            <td data-label="Product Code"><?php echo $row['product_code'] ?></td>
                            <td data-label="Product Name"><?php echo $row['name'] ?></td>
                            <td data-label="Available Quantity" class="text-end">
                                <?php if(has_permission('stocks.manage') && $qty < $row['alert_restock']): ?>
                                <a href="javascript:void(0)" class="restock me-1" data-pid="<?php echo $row['product_id'] ?>" data-name="<?php echo htmlspecialchars($row['product_code'].' - '.$row['name'], ENT_QUOTES) ?>">Restock</a>
                                <?php endif; ?>
                                <?php echo $qty ?>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</section>

<script>
$(function(){
    $('.restock').click(function(){
        uni_modal('Add New Stock for <span class="text-primary">' + $(this).attr('data-name') + '</span>', 'manage_stock.php?pid=' + $(this).attr('data-pid'))
    })
    $('#inventory').dataTable()
})
</script>
