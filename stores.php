<?php
if(!has_permission('stores.view')){
    exit('<div class="alert alert-danger">You are not authorized to view stores.</div>');
}
$stores = $conn->query("
    SELECT s.*, COUNT(DISTINCT si.product_id) as product_count, COALESCE(SUM(si.quantity),0) as total_inventory
    FROM stores s
    LEFT JOIN store_inventory si ON si.store_id = s.store_id
    GROUP BY s.store_id
    ORDER BY s.name ASC
");
$transfers = $conn->query("
    SELECT st.*, p.name as product_name, fs.name as from_store_name, ts.name as to_store_name
    FROM stock_transfers st
    INNER JOIN product_list p ON p.product_id = st.product_id
    INNER JOIN stores fs ON fs.store_id = st.from_store_id
    INNER JOIN stores ts ON ts.store_id = st.to_store_id
    ORDER BY st.transfer_date DESC
    LIMIT 30
");
?>
<div class="row g-3">
    <div class="col-12">
        <div class="card rounded-0 shadow">
            <div class="card-header d-flex justify-content-between">
                <h3 class="mb-0">Stores</h3>
                <?php if(has_permission('stores.manage')): ?><button class="btn btn-dark btn-sm rounded-0" id="create_store">Add Store</button><?php endif; ?>
            </div>
            <div class="card-body">
                <table class="table table-bordered table-hover table-striped" id="stores-table">
                    <thead><tr><th>Code</th><th>Name</th><th>Phone</th><th>Manager</th><th>Inventory</th><th>Status</th><th>Action</th></tr></thead>
                    <tbody>
                        <?php while($row = $stores->fetch_assoc()): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($row['store_code']) ?></td>
                            <td><?php echo htmlspecialchars($row['name']) ?></td>
                            <td><?php echo htmlspecialchars($row['phone']) ?></td>
                            <td><?php echo htmlspecialchars($row['manager_name']) ?></td>
                            <td class="text-end"><?php echo format_num($row['total_inventory']) ?></td>
                            <td><?php echo (int)$row['status'] === 1 ? 'Active' : 'Inactive' ?></td>
                            <td class="text-center">
                                <?php if(has_permission('stores.manage')): ?>
                                <button class="btn btn-primary btn-sm rounded-0 edit_store" data-id="<?php echo $row['store_id'] ?>">Edit</button>
                                <button class="btn btn-danger btn-sm rounded-0 delete_store" data-id="<?php echo $row['store_id'] ?>" data-name="<?php echo htmlspecialchars($row['name'], ENT_QUOTES) ?>">Delete</button>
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
                <h5 class="mb-0">Inter-Store Stock Transfers</h5>
                <?php if(has_permission('stores.manage')): ?><button class="btn btn-dark btn-sm rounded-0" id="create_transfer">Transfer Stock</button><?php endif; ?>
            </div>
            <div class="card-body">
                <table class="table table-sm table-bordered" id="transfer-table">
                    <thead><tr><th>Date</th><th>Product</th><th>From</th><th>To</th><th>Qty</th><th>Status</th></tr></thead>
                    <tbody>
                        <?php while($row = $transfers->fetch_assoc()): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($row['transfer_date']) ?></td>
                            <td><?php echo htmlspecialchars($row['product_name']) ?></td>
                            <td><?php echo htmlspecialchars($row['from_store_name']) ?></td>
                            <td><?php echo htmlspecialchars($row['to_store_name']) ?></td>
                            <td class="text-end"><?php echo format_num($row['quantity']) ?></td>
                            <td><?php echo htmlspecialchars($row['status']) ?></td>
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
    $('#stores-table').DataTable({columnDefs:[{orderable:false,targets:6}]})
    $('#transfer-table').DataTable({searching:false,paging:false,info:false})
    $('#create_store').click(function(){ uni_modal('Add Store','manage_store.php','mid-large') })
    $('#create_transfer').click(function(){ uni_modal('Transfer Stock','manage_transfer.php','mid-large') })
    $('.edit_store').click(function(){ uni_modal('Edit Store','manage_store.php?id=' + $(this).data('id'),'mid-large') })
    $('.delete_store').click(function(){ _conf('Delete <b>' + $(this).data('name') + '</b>?','delete_store',[$(this).data('id')]) })
})
function delete_store(id){
    $.post('./api/index.php?module=stores&action=delete',{id:id},function(resp){ if(resp.status==='success'){ location.reload() } else { alert(resp.msg || 'Unable to delete store.') } },'json').fail(function(){ alert('An error occurred.') })
}
</script>
