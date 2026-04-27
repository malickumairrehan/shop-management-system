<?php
if(!has_permission('customers.view')){
    exit('<div class="alert alert-danger">You are not authorized to view customers.</div>');
}

$customers = $conn->query("
    SELECT c.*,
        COALESCE(SUM(lp.points), 0) as current_points,
        COALESCE(SUM(t.total), 0) as lifetime_value,
        COUNT(DISTINCT t.transaction_id) as total_orders,
        MAX(t.date_added) as last_purchase
    FROM customers c
    LEFT JOIN loyalty_points lp ON lp.customer_id = c.customer_id
    LEFT JOIN transaction_list t ON t.customer_id = c.customer_id
    GROUP BY c.customer_id
    ORDER BY c.name ASC
");
?>
<section class="page-section">
    <div class="page-hero">
        <h2>Customer Management & Loyalty</h2>
        <p>Browse customer profiles, loyalty balances, and purchase value in a layout optimized for desktop and mobile alike.</p>
    </div>

    <div class="surface-panel">
        <div class="surface-panel-header">
            <div>
                <h3 class="mb-1">Customer Directory</h3>
                <p class="text-muted mb-0">Track transaction history, current points, and lifetime customer value.</p>
            </div>
            <?php if(has_permission('customers.manage')): ?>
            <div class="page-toolbar-actions">
                <button class="btn btn-dark" id="create_customer" type="button">Add Customer</button>
            </div>
            <?php endif; ?>
        </div>
        <div class="surface-panel-body">
            <div class="table-shell table-responsive-stack">
                <table class="table table-bordered table-hover table-striped" id="customers-table">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Customer ID</th>
                            <th>Name</th>
                            <th>Phone</th>
                            <th>Email</th>
                            <th>Points</th>
                            <th>Orders</th>
                            <th>Lifetime Value</th>
                            <th>Last Purchase</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php $i = 1; while($row = $customers->fetch_assoc()): ?>
                        <tr>
                            <td data-label="#" class="text-center"><?php echo $i++ ?></td>
                            <td data-label="Customer ID"><?php echo htmlspecialchars($row['customer_code']) ?></td>
                            <td data-label="Name"><?php echo htmlspecialchars($row['name']) ?></td>
                            <td data-label="Phone"><?php echo htmlspecialchars($row['phone']) ?></td>
                            <td data-label="Email"><?php echo htmlspecialchars($row['email']) ?></td>
                            <td data-label="Points" class="text-end"><?php echo format_num($row['current_points']) ?></td>
                            <td data-label="Orders" class="text-end"><?php echo format_num($row['total_orders']) ?></td>
                            <td data-label="Lifetime Value" class="text-end"><?php echo format_num($row['lifetime_value'], 2) ?></td>
                            <td data-label="Last Purchase"><?php echo $row['last_purchase'] ? date('Y-m-d', strtotime($row['last_purchase'])) : 'N/A' ?></td>
                            <td data-label="Action" class="text-center">
                                <div class="btn-group">
                                    <button class="btn btn-info btn-sm view_customer" data-id="<?php echo $row['customer_id'] ?>">View</button>
                                    <?php if(has_permission('customers.manage')): ?>
                                    <button class="btn btn-primary btn-sm edit_customer" data-id="<?php echo $row['customer_id'] ?>">Edit</button>
                                    <button class="btn btn-danger btn-sm delete_customer" data-id="<?php echo $row['customer_id'] ?>" data-name="<?php echo htmlspecialchars($row['name'], ENT_QUOTES) ?>">Delete</button>
                                    <?php endif; ?>
                                </div>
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
    $('#customers-table').DataTable({
        columnDefs:[{orderable:false,targets:9}]
    })
    $('#create_customer').click(function(){
        uni_modal('Add Customer', 'manage_customer.php', 'mid-large')
    })
    $('.view_customer').click(function(){
        uni_modal('Customer Profile', 'view_customer.php?id=' + $(this).data('id'), 'large')
    })
    $('.edit_customer').click(function(){
        uni_modal('Edit Customer', 'manage_customer.php?id=' + $(this).data('id'), 'mid-large')
    })
    $('.delete_customer').click(function(){
        _conf('Delete <b>' + $(this).data('name') + '</b>?', 'delete_customer', [$(this).data('id')])
    })
})
function delete_customer(id){
    $.post('./api/index.php?module=customers&action=delete', {id:id}, function(resp){
        if(resp.status === 'success'){
            location.reload()
        }else{
            alert(resp.msg || 'Unable to delete customer.')
        }
    }, 'json').fail(function(){
        alert('An error occurred.')
    })
}
</script>
