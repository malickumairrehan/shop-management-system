<?php
if(!has_permission('staff.view')){
    exit('<div class="alert alert-danger">You are not authorized to view staff.</div>');
}

$staff_rows = $conn->query("SELECT sp.*, s.name as store_name FROM staff_profiles sp LEFT JOIN stores s ON s.store_id = sp.store_id ORDER BY sp.name ASC");
$shift_rows = $conn->query("SELECT ss.*, sp.name as staff_name FROM staff_shifts ss INNER JOIN staff_profiles sp ON sp.staff_id = ss.staff_id ORDER BY ss.shift_date DESC, ss.start_time DESC LIMIT 20");
$attendance_rows = $conn->query("SELECT al.*, sp.name as staff_name FROM attendance_logs al INNER JOIN staff_profiles sp ON sp.staff_id = al.staff_id ORDER BY al.attendance_date DESC, al.check_in DESC LIMIT 20");
?>
<div class="row g-3">
    <div class="col-12">
        <div class="card rounded-0 shadow">
            <div class="card-header d-flex justify-content-between">
                <h3 class="card-title mb-0">Staff Profiles</h3>
                <?php if(has_permission('staff.manage')): ?><button class="btn btn-dark btn-sm rounded-0" id="create_staff">Add Staff</button><?php endif; ?>
            </div>
            <div class="card-body">
                <table class="table table-bordered table-hover table-striped" id="staff-table">
                    <thead><tr><th>Name</th><th>Role</th><th>Store</th><th>Salary</th><th>Contact</th><th>Status</th><th>Action</th></tr></thead>
                    <tbody>
                    <?php while($row = $staff_rows->fetch_assoc()): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($row['name']) ?></td>
                            <td><?php echo htmlspecialchars($row['role_title']) ?></td>
                            <td><?php echo htmlspecialchars($row['store_name']) ?></td>
                            <td class="text-end"><?php echo format_num($row['salary'],2) ?></td>
                            <td><?php echo htmlspecialchars($row['contact_no']) ?></td>
                            <td><?php echo (int)$row['status'] === 1 ? 'Active' : 'Inactive' ?></td>
                            <td class="text-center">
                                <?php if(has_permission('staff.manage')): ?>
                                <button class="btn btn-primary btn-sm rounded-0 edit_staff" data-id="<?php echo $row['staff_id'] ?>">Edit</button>
                                <button class="btn btn-danger btn-sm rounded-0 delete_staff" data-id="<?php echo $row['staff_id'] ?>" data-name="<?php echo htmlspecialchars($row['name'], ENT_QUOTES) ?>">Delete</button>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <div class="col-md-6">
        <div class="card rounded-0 shadow">
            <div class="card-header d-flex justify-content-between">
                <h5 class="mb-0">Shift Assignments</h5>
                <?php if(has_permission('staff.manage')): ?><button class="btn btn-dark btn-sm rounded-0" id="create_shift">Add Shift</button><?php endif; ?>
            </div>
            <div class="card-body">
                <table class="table table-sm table-bordered" id="shift-table">
                    <thead><tr><th>Staff</th><th>Date</th><th>Time</th><th>Status</th><th>Action</th></tr></thead>
                    <tbody>
                    <?php while($row = $shift_rows->fetch_assoc()): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($row['staff_name']) ?></td>
                            <td><?php echo htmlspecialchars($row['shift_date']) ?></td>
                            <td><?php echo htmlspecialchars($row['start_time']) ?> - <?php echo htmlspecialchars($row['end_time']) ?></td>
                            <td><?php echo htmlspecialchars($row['status']) ?></td>
                            <td class="text-center"><?php if(has_permission('staff.manage')): ?><button class="btn btn-danger btn-sm rounded-0 delete_shift" data-id="<?php echo $row['shift_id'] ?>">Delete</button><?php endif; ?></td>
                        </tr>
                    <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <div class="col-md-6">
        <div class="card rounded-0 shadow">
            <div class="card-header d-flex justify-content-between">
                <h5 class="mb-0">Attendance Tracking</h5>
                <?php if(has_permission('staff.manage')): ?><button class="btn btn-dark btn-sm rounded-0" id="create_attendance">Record Attendance</button><?php endif; ?>
            </div>
            <div class="card-body">
                <table class="table table-sm table-bordered" id="attendance-table">
                    <thead><tr><th>Staff</th><th>Date</th><th>Check In</th><th>Check Out</th><th>Action</th></tr></thead>
                    <tbody>
                    <?php while($row = $attendance_rows->fetch_assoc()): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($row['staff_name']) ?></td>
                            <td><?php echo htmlspecialchars($row['attendance_date']) ?></td>
                            <td><?php echo htmlspecialchars($row['check_in']) ?></td>
                            <td><?php echo htmlspecialchars($row['check_out']) ?></td>
                            <td class="text-center"><?php if(has_permission('staff.manage')): ?><button class="btn btn-danger btn-sm rounded-0 delete_attendance" data-id="<?php echo $row['attendance_id'] ?>">Delete</button><?php endif; ?></td>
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
    $('#staff-table').DataTable({columnDefs:[{orderable:false,targets:6}]})
    $('#shift-table').DataTable({searching:false,paging:false,info:false,columnDefs:[{orderable:false,targets:4}]})
    $('#attendance-table').DataTable({searching:false,paging:false,info:false,columnDefs:[{orderable:false,targets:4}]})
    $('#create_staff').click(function(){ uni_modal('Add Staff','manage_staff.php','mid-large') })
    $('#create_shift').click(function(){ uni_modal('Add Shift','manage_shift.php','mid-large') })
    $('#create_attendance').click(function(){ uni_modal('Record Attendance','manage_attendance.php','mid-large') })
    $('.edit_staff').click(function(){ uni_modal('Edit Staff','manage_staff.php?id=' + $(this).data('id'),'mid-large') })
    $('.delete_staff').click(function(){ _conf('Delete <b>' + $(this).data('name') + '</b>?','delete_staff',[$(this).data('id')]) })
    $('.delete_shift').click(function(){ _conf('Delete this shift?','delete_shift',[$(this).data('id')]) })
    $('.delete_attendance').click(function(){ _conf('Delete this attendance log?','delete_attendance',[$(this).data('id')]) })
})
function delete_staff(id){ $.post('./api/index.php?module=staff&action=delete',{id:id},reloadHandler,'json').fail(errorHandler) }
function delete_shift(id){ $.post('./api/index.php?module=staff&action=delete_shift',{id:id},reloadHandler,'json').fail(errorHandler) }
function delete_attendance(id){ $.post('./api/index.php?module=staff&action=delete_attendance',{id:id},reloadHandler,'json').fail(errorHandler) }
function reloadHandler(resp){ if(resp.status === 'success'){ location.reload() } else { alert(resp.msg || 'Unable to complete request.') } }
function errorHandler(){ alert('An error occurred.') }
</script>
