<?php
if(!has_permission('suppliers.view')){
    exit('<div class="alert alert-danger">You are not authorized to view suppliers.</div>');
}
$suppliers = $conn->query("
    SELECT s.*, COUNT(DISTINCT po.purchase_order_id) as total_orders, COALESCE(SUM(po.total_amount),0) as total_spend
    FROM suppliers s
    LEFT JOIN purchase_orders po ON po.supplier_id = s.supplier_id
    GROUP BY s.supplier_id
    ORDER BY s.name ASC
");
$purchase_orders = $conn->query("
    SELECT po.*, s.name as supplier_name, st.name as store_name
    FROM purchase_orders po
    INNER JOIN suppliers s ON s.supplier_id = po.supplier_id
    LEFT JOIN stores st ON st.store_id = po.store_id
    ORDER BY po.order_date DESC, po.purchase_order_id DESC
    LIMIT 30
");
?>
<div class="row g-3">
    <div class="col-12">
        <div class="card rounded-0 shadow">
            <div class="card-header d-flex justify-content-between">
                <h3 class="mb-0">Suppliers</h3>
                <?php if(has_permission('suppliers.manage')): ?><button class="btn btn-dark btn-sm rounded-0" id="create_supplier">Add Supplier</button><?php endif; ?>
            </div>
            <div class="card-body">
                <table class="table table-bordered table-hover table-striped" id="suppliers-table">
                    <thead><tr><th>Code</th><th>Name</th><th>Company</th><th>Contact</th><th>Orders</th><th>Total Spend</th><th>Action</th></tr></thead>
                    <tbody>
                    <?php while($row = $suppliers->fetch_assoc()): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($row['supplier_code']) ?></td>
                            <td><?php echo htmlspecialchars($row['name']) ?></td>
                            <td><?php echo htmlspecialchars($row['company']) ?></td>
                            <td><?php echo htmlspecialchars($row['phone']) ?></td>
                            <td class="text-end"><?php echo format_num($row['total_orders']) ?></td>
                            <td class="text-end"><?php echo format_num($row['total_spend'],2) ?></td>
                            <td class="text-center">
                                <?php if(has_permission('suppliers.manage')): ?>
                                <button class="btn btn-primary btn-sm rounded-0 edit_supplier" data-id="<?php echo $row['supplier_id'] ?>">Edit</button>
                                <button class="btn btn-danger btn-sm rounded-0 delete_supplier" data-id="<?php echo $row['supplier_id'] ?>" data-name="<?php echo htmlspecialchars($row['name'], ENT_QUOTES) ?>">Delete</button>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <div class="col-12">
        <div class="card rounded-0 shadow">
            <div class="card-header d-flex justify-content-between">
                <h5 class="mb-0">Purchase Orders</h5>
                <?php if(has_permission('suppliers.manage')): ?><button class="btn btn-dark btn-sm rounded-0" id="create_purchase_order">Create PO</button><?php endif; ?>
            </div>
            <div class="card-body">
                <table class="table table-sm table-bordered" id="po-table">
                    <thead><tr><th>PO No</th><th>Date</th><th>Supplier</th><th>Store</th><th>Status</th><th>Total</th><th>Action</th></tr></thead>
                    <tbody>
                    <?php while($row = $purchase_orders->fetch_assoc()): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($row['po_number']) ?></td>
                            <td><?php echo htmlspecialchars($row['order_date']) ?></td>
                            <td><?php echo htmlspecialchars($row['supplier_name']) ?></td>
                            <td><?php echo htmlspecialchars($row['store_name']) ?></td>
                            <td><?php echo htmlspecialchars($row['status']) ?></td>
                            <td class="text-end"><?php echo format_num($row['total_amount'],2) ?></td>
                            <td class="text-center"><?php if(has_permission('suppliers.manage')): ?><button class="btn btn-danger btn-sm rounded-0 delete_po" data-id="<?php echo $row['purchase_order_id'] ?>">Delete</button><?php endif; ?></td>
                        </tr>
                    <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
<script>
$(function(){
    $('#suppliers-table').DataTable({columnDefs:[{orderable:false,targets:6}]})
    $('#po-table').DataTable({searching:false,paging:false,info:false,columnDefs:[{orderable:false,targets:6}]})
    $('#create_supplier').click(function(){ uni_modal('Add Supplier','manage_supplier_profile.php','mid-large') })
    $('#create_purchase_order').click(function(){ uni_modal('Create Purchase Order','manage_purchase_order.php','large') })
    $('.edit_supplier').click(function(){ uni_modal('Edit Supplier','manage_supplier_profile.php?id=' + $(this).data('id'),'mid-large') })
    $('.delete_supplier').click(function(){ _conf('Delete <b>' + $(this).data('name') + '</b>?','delete_supplier',[$(this).data('id')]) })
    $('.delete_po').click(function(){ _conf('Delete this purchase order?','delete_po',[$(this).data('id')]) })
})
function delete_supplier(id){ $.post('./api/index.php?module=suppliers&action=delete',{id:id},reloadHandler,'json').fail(errorHandler) }
function delete_po(id){ $.post('./api/index.php?module=suppliers&action=delete_purchase_order',{id:id},reloadHandler,'json').fail(errorHandler) }
function reloadHandler(resp){ if(resp.status === 'success'){ location.reload() } else { alert(resp.msg || 'Unable to complete request.') } }
function errorHandler(){ alert('An error occurred.') }
</script>
