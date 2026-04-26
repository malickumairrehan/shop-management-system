<?php
require_once('auth.php');
ensure_authenticated($conn);
if(!has_permission('staff.manage')){
    exit('<div class="alert alert-danger mb-0">You are not authorized to manage shifts.</div>');
}
$staff_rows = $conn->query("SELECT staff_id, name FROM staff_profiles WHERE status = 1 ORDER BY name ASC");
$stores = $conn->query("SELECT store_id, name FROM stores WHERE status = 1 ORDER BY name ASC");
?>
<div class="container-fluid">
    <form id="shift-form">
        <div class="mb-2"><label class="form-label">Staff</label><select name="staff_id" class="form-select form-select-sm rounded-0" required><?php while($staff = $staff_rows->fetch_assoc()): ?><option value="<?php echo $staff['staff_id'] ?>"><?php echo htmlspecialchars($staff['name']) ?></option><?php endwhile; ?></select></div>
        <div class="mb-2"><label class="form-label">Store</label><select name="store_id" class="form-select form-select-sm rounded-0"><?php while($store = $stores->fetch_assoc()): ?><option value="<?php echo $store['store_id'] ?>"><?php echo htmlspecialchars($store['name']) ?></option><?php endwhile; ?></select></div>
        <div class="mb-2"><label class="form-label">Shift Date</label><input type="date" name="shift_date" value="<?php echo date('Y-m-d') ?>" class="form-control form-control-sm rounded-0" required></div>
        <div class="mb-2"><label class="form-label">Start Time</label><input type="time" name="start_time" class="form-control form-control-sm rounded-0" required></div>
        <div class="mb-2"><label class="form-label">End Time</label><input type="time" name="end_time" class="form-control form-control-sm rounded-0" required></div>
        <div class="mb-2"><label class="form-label">Notes</label><textarea name="notes" class="form-control rounded-0" rows="2"></textarea></div>
        <div class="mb-2"><label class="form-label">Status</label><select name="status" class="form-select form-select-sm rounded-0"><option value="scheduled">Scheduled</option><option value="completed">Completed</option><option value="cancelled">Cancelled</option></select></div>
    </form>
</div>
<script>
$(function(){ $('#shift-form').submit(function(e){ e.preventDefault(); $.post('./api/index.php?module=staff&action=save_shift',$(this).serialize(),function(resp){ if(resp.status==='success'){ $('#uni_modal').on('hide.bs.modal',function(){ location.reload() }); $('#uni_modal').modal('hide'); } else { alert(resp.msg || 'Unable to save shift.') } },'json').fail(function(){ alert('An error occurred.') }) }) })
</script>
