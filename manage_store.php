<?php
require_once('auth.php');
ensure_authenticated($conn);
if(!has_permission('stores.manage')){
    exit('<div class="alert alert-danger mb-0">You are not authorized to manage stores.</div>');
}
$store = array('store_id'=>'','store_code'=>'','name'=>'','phone'=>'','email'=>'','address'=>'','manager_name'=>'','status'=>1);
if(isset($_GET['id'])){
    $stmt = $conn->prepare("SELECT * FROM stores WHERE store_id = ? LIMIT 1");
    if($stmt){
        $id = (int) $_GET['id'];
        $stmt->bind_param('i', $id);
        $stmt->execute();
        $result = $stmt->get_result();
        $store = $result ? $result->fetch_assoc() : $store;
        $stmt->close();
    }
}
?>
<div class="container-fluid">
    <form id="store-form">
        <input type="hidden" name="store_id" value="<?php echo htmlspecialchars($store['store_id']) ?>">
        <div class="mb-2"><label class="form-label">Store Code</label><input type="text" name="store_code" class="form-control form-control-sm rounded-0" value="<?php echo htmlspecialchars($store['store_code']) ?>" required></div>
        <div class="mb-2"><label class="form-label">Store Name</label><input type="text" name="name" class="form-control form-control-sm rounded-0" value="<?php echo htmlspecialchars($store['name']) ?>" required></div>
        <div class="mb-2"><label class="form-label">Phone</label><input type="text" name="phone" class="form-control form-control-sm rounded-0" value="<?php echo htmlspecialchars($store['phone']) ?>"></div>
        <div class="mb-2"><label class="form-label">Email</label><input type="email" name="email" class="form-control form-control-sm rounded-0" value="<?php echo htmlspecialchars($store['email']) ?>"></div>
        <div class="mb-2"><label class="form-label">Manager Name</label><input type="text" name="manager_name" class="form-control form-control-sm rounded-0" value="<?php echo htmlspecialchars($store['manager_name']) ?>"></div>
        <div class="mb-2"><label class="form-label">Address</label><textarea name="address" class="form-control rounded-0" rows="2"><?php echo htmlspecialchars($store['address']) ?></textarea></div>
        <div class="mb-2"><label class="form-label">Status</label><select name="status" class="form-select form-select-sm rounded-0"><option value="1" <?php echo (int)$store['status'] === 1 ? 'selected' : '' ?>>Active</option><option value="0" <?php echo (int)$store['status'] === 0 ? 'selected' : '' ?>>Inactive</option></select></div>
    </form>
</div>
<script>
$(function(){ $('#store-form').submit(function(e){ e.preventDefault(); $.post('./api/index.php?module=stores&action=save',$(this).serialize(),function(resp){ if(resp.status==='success'){ $('#uni_modal').on('hide.bs.modal',function(){ location.reload() }); $('#uni_modal').modal('hide'); } else { alert(resp.msg || 'Unable to save store.') } },'json').fail(function(){ alert('An error occurred.') }) }) })
</script>
