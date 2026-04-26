<?php
require_once('auth.php');
ensure_authenticated($conn);
if(!has_permission('stores.manage')){
    exit('<div class="alert alert-danger mb-0">You are not authorized to transfer stock.</div>');
}
$stores = $conn->query("SELECT store_id, name FROM stores WHERE status = 1 ORDER BY name ASC");
$products = $conn->query("SELECT product_id, product_code, name FROM product_list WHERE delete_flag = 0 AND status = 1 ORDER BY name ASC");
?>
<div class="container-fluid">
    <form id="transfer-form">
        <div class="mb-2"><label class="form-label">Product</label><select name="product_id" class="form-select form-select-sm rounded-0"><?php while($product = $products->fetch_assoc()): ?><option value="<?php echo $product['product_id'] ?>"><?php echo htmlspecialchars($product['product_code'] . ' - ' . $product['name']) ?></option><?php endwhile; ?></select></div>
        <div class="mb-2"><label class="form-label">From Store</label><select name="from_store_id" class="form-select form-select-sm rounded-0"><?php while($store = $stores->fetch_assoc()): ?><option value="<?php echo $store['store_id'] ?>"><?php echo htmlspecialchars($store['name']) ?></option><?php endwhile; ?></select></div>
        <?php $stores2 = $conn->query("SELECT store_id, name FROM stores WHERE status = 1 ORDER BY name ASC"); ?>
        <div class="mb-2"><label class="form-label">To Store</label><select name="to_store_id" class="form-select form-select-sm rounded-0"><?php while($store = $stores2->fetch_assoc()): ?><option value="<?php echo $store['store_id'] ?>"><?php echo htmlspecialchars($store['name']) ?></option><?php endwhile; ?></select></div>
        <div class="mb-2"><label class="form-label">Quantity</label><input type="number" step="any" name="quantity" class="form-control form-control-sm rounded-0 text-end" required></div>
        <div class="mb-2"><label class="form-label">Remarks</label><textarea name="remarks" class="form-control rounded-0" rows="2"></textarea></div>
    </form>
</div>
<script>
$(function(){ $('#transfer-form').submit(function(e){ e.preventDefault(); $.post('./api/index.php?module=stores&action=save_transfer',$(this).serialize(),function(resp){ if(resp.status==='success'){ $('#uni_modal').on('hide.bs.modal',function(){ location.reload() }); $('#uni_modal').modal('hide'); } else { alert(resp.msg || 'Unable to transfer stock.') } },'json').fail(function(){ alert('An error occurred.') }) }) })
</script>
