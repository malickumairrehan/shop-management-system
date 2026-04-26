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
<div class="card rounded-0 shadow">
    <div class="card-header d-flex justify-content-between">
        <h3 class="card-title mb-0">Customers</h3>
        <?php if(has_permission('customers.manage')): ?>
        <button class="btn btn-dark btn-sm rounded-0" id="create_customer" type="button">Add Customer</button>
        <?php endif; ?>
    </div>
    <div class="card-body">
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
                    <td><?php echo $i++ ?></td>
                    <td><?php echo htmlspecialchars($row['customer_code']) ?></td>
                    <td><?php echo htmlspecialchars($row['name']) ?></td>
                    <td><?php echo htmlspecialchars($row['phone']) ?></td>
                    <td><?php echo htmlspecialchars($row['email']) ?></td>
                    <td class="text-end"><?php echo format_num($row['current_points']) ?></td>
                    <td class="text-end"><?php echo format_num($row['total_orders']) ?></td>
                    <td class="text-end"><?php echo format_num($row['lifetime_value'], 2) ?></td>
                    <td><?php echo $row['last_purchase'] ? date('Y-m-d', strtotime($row['last_purchase'])) : 'N/A' ?></td>
                    <td class="text-center">
                        <div class="btn-group">
                            <button class="btn btn-info btn-sm rounded-0 view_customer" data-id="<?php echo $row['customer_id'] ?>">View</button>
                            <?php if(has_permission('customers.manage')): ?>
                            <button class="btn btn-primary btn-sm rounded-0 edit_customer" data-id="<?php echo $row['customer_id'] ?>">Edit</button>
                            <button class="btn btn-danger btn-sm rounded-0 delete_customer" data-id="<?php echo $row['customer_id'] ?>" data-name="<?php echo htmlspecialchars($row['name'], ENT_QUOTES) ?>">Delete</button>
                            <?php endif; ?>
                        </div>
                    </td>
                </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </div>
</div>
<script>
$(function(){
    $('#customers-table').DataTable({
        columnDefs:[{orderable:false,targets:9}]
    })
    $('#create_customer').click(function(){
        uni_modal('Add Customer','manage_customer.php','mid-large')
    })
    $('.view_customer').click(function(){
        uni_modal('Customer Profile','view_customer.php?id=' + $(this).data('id'),'large')
    })
    $('.edit_customer').click(function(){
        uni_modal('Edit Customer','manage_customer.php?id=' + $(this).data('id'),'mid-large')
    })
    $('.delete_customer').click(function(){
        _conf('Delete <b>' + $(this).data('name') + '</b>?','delete_customer',[$(this).data('id')])
    })
})
function delete_customer(id){
    $.post('./api/index.php?module=customers&action=delete',{id:id},function(resp){
        if(resp.status === 'success'){
            location.reload()
        }else{
            alert(resp.msg || 'Unable to delete customer.')
        }
    },'json').fail(function(){
        alert('An error occurred.')
    })
}
</script>
