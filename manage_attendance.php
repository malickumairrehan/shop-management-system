<?php
require_once('auth.php');
ensure_authenticated($conn);
if(!has_permission('staff.manage')){
    exit('<div class="alert alert-danger mb-0">You are not authorized to manage attendance.</div>');
}
$staff_rows = $conn->query("SELECT staff_id, name FROM staff_profiles WHERE status = 1 ORDER BY name ASC");
$stores = $conn->query("SELECT store_id, name FROM stores WHERE status = 1 ORDER BY name ASC");
$shifts = $conn->query("SELECT shift_id, shift_date, start_time, end_time FROM staff_shifts ORDER BY shift_date DESC LIMIT 50");
?>
<div class="container-fluid">
    <form id="attendance-form">
        <div class="mb-2"><label class="form-label">Staff</label><select name="staff_id" class="form-select form-select-sm rounded-0" required><?php while($staff = $staff_rows->fetch_assoc()): ?><option value="<?php echo $staff['staff_id'] ?>"><?php echo htmlspecialchars($staff['name']) ?></option><?php endwhile; ?></select></div>
        <div class="mb-2"><label class="form-label">Shift</label><select name="shift_id" class="form-select form-select-sm rounded-0"><option value="">Manual</option><?php while($shift = $shifts->fetch_assoc()): ?><option value="<?php echo $shift['shift_id'] ?>"><?php echo htmlspecialchars($shift['shift_date'] . ' ' . $shift['start_time'] . '-' . $shift['end_time']) ?></option><?php endwhile; ?></select></div>
        <div class="mb-2"><label class="form-label">Store</label><select name="store_id" class="form-select form-select-sm rounded-0"><?php while($store = $stores->fetch_assoc()): ?><option value="<?php echo $store['store_id'] ?>"><?php echo htmlspecialchars($store['name']) ?></option><?php endwhile; ?></select></div>
        <div class="mb-2"><label class="form-label">Attendance Date</label><input type="date" name="attendance_date" value="<?php echo date('Y-m-d') ?>" class="form-control form-control-sm rounded-0" required></div>
        <div class="mb-2"><label class="form-label">Check In</label><input type="datetime-local" name="check_in" class="form-control form-control-sm rounded-0"></div>
        <div class="mb-2"><label class="form-label">Check Out</label><input type="datetime-local" name="check_out" class="form-control form-control-sm rounded-0"></div>
        <div class="mb-2"><label class="form-label">Status</label><select name="status" class="form-select form-select-sm rounded-0"><option value="present">Present</option><option value="late">Late</option><option value="absent">Absent</option><option value="leave">Leave</option></select></div>
        <div class="mb-2"><label class="form-label">Remarks</label><textarea name="remarks" class="form-control rounded-0" rows="2"></textarea></div>
    </form>
</div>
<script>
$(function(){ $('#attendance-form').submit(function(e){ e.preventDefault(); $.post('./api/index.php?module=staff&action=save_attendance',$(this).serialize(),function(resp){ if(resp.status==='success'){ $('#uni_modal').on('hide.bs.modal',function(){ location.reload() }); $('#uni_modal').modal('hide'); } else { alert(resp.msg || 'Unable to save attendance.') } },'json').fail(function(){ alert('An error occurred.') }) }) })
</script>
