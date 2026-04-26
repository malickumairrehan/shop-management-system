<?php
require_once('auth.php');
ensure_authenticated($conn);
if(!has_permission('staff.manage')){
    exit('<div class="alert alert-danger mb-0">You are not authorized to manage staff.</div>');
}
$staff = array('staff_id'=>'','user_id'=>'','store_id'=>'','name'=>'','role_title'=>'','salary'=>'0','contact_no'=>'','email'=>'','address'=>'','status'=>1);
if(isset($_GET['id'])){
    $stmt = $conn->prepare("SELECT * FROM staff_profiles WHERE staff_id = ? LIMIT 1");
    if($stmt){
        $id = (int) $_GET['id'];
        $stmt->bind_param('i', $id);
        $stmt->execute();
        $result = $stmt->get_result();
        $staff = $result ? $result->fetch_assoc() : $staff;
        $stmt->close();
    }
}
$stores = $conn->query("SELECT store_id, name FROM stores WHERE status = 1 ORDER BY name ASC");
$users = $conn->query("SELECT user_id, fullname, username FROM user_list WHERE status = 1 ORDER BY fullname ASC");
?>
<div class="container-fluid">
    <form id="staff-form">
        <input type="hidden" name="staff_id" value="<?php echo htmlspecialchars($staff['staff_id']) ?>">
        <div class="mb-2"><label class="form-label">Name</label><input type="text" name="name" class="form-control form-control-sm rounded-0" value="<?php echo htmlspecialchars($staff['name']) ?>" required></div>
        <div class="mb-2"><label class="form-label">Role</label><input type="text" name="role_title" class="form-control form-control-sm rounded-0" value="<?php echo htmlspecialchars($staff['role_title']) ?>" required></div>
        <div class="mb-2"><label class="form-label">Linked User</label><select name="user_id" class="form-select form-select-sm rounded-0"><option value="">Standalone Profile</option><?php while($user = $users->fetch_assoc()): ?><option value="<?php echo $user['user_id'] ?>" <?php echo (string)$staff['user_id'] === (string)$user['user_id'] ? 'selected' : '' ?>><?php echo htmlspecialchars($user['fullname'] . ' (' . $user['username'] . ')') ?></option><?php endwhile; ?></select></div>
        <div class="mb-2"><label class="form-label">Store</label><select name="store_id" class="form-select form-select-sm rounded-0"><?php while($store = $stores->fetch_assoc()): ?><option value="<?php echo $store['store_id'] ?>" <?php echo (string)$staff['store_id'] === (string)$store['store_id'] ? 'selected' : '' ?>><?php echo htmlspecialchars($store['name']) ?></option><?php endwhile; ?></select></div>
        <div class="mb-2"><label class="form-label">Salary</label><input type="number" step="any" name="salary" class="form-control form-control-sm rounded-0 text-end" value="<?php echo htmlspecialchars($staff['salary']) ?>"></div>
        <div class="mb-2"><label class="form-label">Contact</label><input type="text" name="contact_no" class="form-control form-control-sm rounded-0" value="<?php echo htmlspecialchars($staff['contact_no']) ?>"></div>
        <div class="mb-2"><label class="form-label">Email</label><input type="email" name="email" class="form-control form-control-sm rounded-0" value="<?php echo htmlspecialchars($staff['email']) ?>"></div>
        <div class="mb-2"><label class="form-label">Address</label><textarea name="address" class="form-control rounded-0" rows="2"><?php echo htmlspecialchars($staff['address']) ?></textarea></div>
        <div class="mb-2"><label class="form-label">Status</label><select name="status" class="form-select form-select-sm rounded-0"><option value="1" <?php echo (int)$staff['status'] === 1 ? 'selected' : '' ?>>Active</option><option value="0" <?php echo (int)$staff['status'] === 0 ? 'selected' : '' ?>>Inactive</option></select></div>
    </form>
</div>
<script>
$(function(){ $('#staff-form').submit(function(e){ e.preventDefault(); $.post('./api/index.php?module=staff&action=save',$(this).serialize(),function(resp){ if(resp.status==='success'){ $('#uni_modal').on('hide.bs.modal',function(){ location.reload() }); $('#uni_modal').modal('hide'); } else { alert(resp.msg || 'Unable to save staff.') } },'json').fail(function(){ alert('An error occurred.') }) }) })
</script>
