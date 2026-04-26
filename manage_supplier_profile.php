<?php
require_once('auth.php');
ensure_authenticated($conn);
if(!has_permission('suppliers.manage')){
    exit('<div class="alert alert-danger mb-0">You are not authorized to manage suppliers.</div>');
}
$supplier = array('supplier_id'=>'','supplier_code'=>'','name'=>'','company'=>'','contact_person'=>'','phone'=>'','email'=>'','address'=>'','status'=>1);
if(isset($_GET['id'])){
    $stmt = $conn->prepare("SELECT * FROM suppliers WHERE supplier_id = ? LIMIT 1");
    if($stmt){
        $id = (int) $_GET['id'];
        $stmt->bind_param('i', $id);
        $stmt->execute();
        $result = $stmt->get_result();
        $supplier = $result ? $result->fetch_assoc() : $supplier;
        $stmt->close();
    }
}
?>
<div class="container-fluid">
    <form id="supplier-profile-form">
        <input type="hidden" name="supplier_id" value="<?php echo htmlspecialchars($supplier['supplier_id']) ?>">
        <div class="mb-2"><label class="form-label">Supplier Code</label><input type="text" name="supplier_code" class="form-control form-control-sm rounded-0" value="<?php echo htmlspecialchars($supplier['supplier_code']) ?>" required></div>
        <div class="mb-2"><label class="form-label">Name</label><input type="text" name="name" class="form-control form-control-sm rounded-0" value="<?php echo htmlspecialchars($supplier['name']) ?>" required></div>
        <div class="mb-2"><label class="form-label">Company</label><input type="text" name="company" class="form-control form-control-sm rounded-0" value="<?php echo htmlspecialchars($supplier['company']) ?>"></div>
        <div class="mb-2"><label class="form-label">Contact Person</label><input type="text" name="contact_person" class="form-control form-control-sm rounded-0" value="<?php echo htmlspecialchars($supplier['contact_person']) ?>"></div>
        <div class="mb-2"><label class="form-label">Phone</label><input type="text" name="phone" class="form-control form-control-sm rounded-0" value="<?php echo htmlspecialchars($supplier['phone']) ?>"></div>
        <div class="mb-2"><label class="form-label">Email</label><input type="email" name="email" class="form-control form-control-sm rounded-0" value="<?php echo htmlspecialchars($supplier['email']) ?>"></div>
        <div class="mb-2"><label class="form-label">Address</label><textarea name="address" class="form-control rounded-0" rows="2"><?php echo htmlspecialchars($supplier['address']) ?></textarea></div>
        <div class="mb-2"><label class="form-label">Status</label><select name="status" class="form-select form-select-sm rounded-0"><option value="1" <?php echo (int)$supplier['status'] === 1 ? 'selected' : '' ?>>Active</option><option value="0" <?php echo (int)$supplier['status'] === 0 ? 'selected' : '' ?>>Inactive</option></select></div>
    </form>
</div>
<script>
$(function(){ $('#supplier-profile-form').submit(function(e){ e.preventDefault(); $.post('./api/index.php?module=suppliers&action=save',$(this).serialize(),function(resp){ if(resp.status==='success'){ $('#uni_modal').on('hide.bs.modal',function(){ location.reload() }); $('#uni_modal').modal('hide'); } else { alert(resp.msg || 'Unable to save supplier.') } },'json').fail(function(){ alert('An error occurred.') }) }) })
</script>
