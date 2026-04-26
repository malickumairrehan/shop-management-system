<?php
if(!has_permission('users.manage')){
    exit('<div class="alert alert-danger">You are not authorized to manage users.</div>');
}

$roles = array();
$role_query = $conn->query("SELECT `role_id`, `name`, `slug` FROM `roles` WHERE `status` = 1 ORDER BY FIELD(`slug`, 'admin', 'manager', 'user'), `name` ASC");
while($role_query && $row = $role_query->fetch_assoc()){
    $roles[] = $row;
}
?>
<div class="card rounded-0 shadow">
    <div class="card-header d-flex justify-content-between align-items-center">
        <div>
            <h3 class="card-title mb-0">User Management</h3>
            <small class="text-muted">Manage accounts, role assignments, and account status.</small>
        </div>
        <div class="card-tools align-middle">
            <button class="btn btn-dark btn-sm py-1 rounded-0" type="button" id="create_new">Add New User</button>
        </div>
    </div>
    <div class="card-body">
        <table class="table table-hover table-striped table-bordered" id="user-table">
            <colgroup>
                <col width="5%">
                <col width="22%">
                <col width="18%">
                <col width="18%">
                <col width="12%">
                <col width="10%">
                <col width="15%">
            </colgroup>
            <thead>
                <tr>
                    <th class="text-center p-0">#</th>
                    <th class="text-center p-0">Name</th>
                    <th class="text-center p-0">Username</th>
                    <th class="text-center p-0">Role</th>
                    <th class="text-center p-0">Status</th>
                    <th class="text-center p-0">Created</th>
                    <th class="text-center p-0">Action</th>
                </tr>
            </thead>
            <tbody>
                <?php
                $sql = "SELECT u.user_id, u.fullname, u.username, u.status, u.date_created, r.role_id, r.name as role_name, r.slug as role_slug
                    FROM `user_list` u
                    LEFT JOIN `roles` r ON r.role_id = u.role_id
                    ORDER BY u.user_id = 1 DESC, u.fullname ASC";
                $qry = $conn->query($sql);
                $i = 1;
                while($row = $qry->fetch_assoc()):
                ?>
                <tr>
                    <td class="text-center p-0"><?php echo $i++; ?></td>
                    <td class="py-1 px-2">
                        <div class="fw-bold"><?php echo htmlspecialchars($row['fullname'], ENT_QUOTES) ?></div>
                        <?php if((int) $row['user_id'] === (int) $_SESSION['user_id']): ?>
                        <small class="text-muted">Current account</small>
                        <?php endif; ?>
                    </td>
                    <td class="py-1 px-2"><?php echo htmlspecialchars($row['username'], ENT_QUOTES) ?></td>
                    <td class="py-1 px-2">
                        <select class="form-select form-select-sm rounded-0 role-selector" data-id="<?php echo $row['user_id'] ?>">
                            <?php foreach($roles as $role): ?>
                            <option value="<?php echo $role['role_id'] ?>" <?php echo (string) $role['role_id'] === (string) $row['role_id'] ? 'selected' : '' ?>>
                                <?php echo htmlspecialchars($role['name'], ENT_QUOTES) ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </td>
                    <td class="py-1 px-2">
                        <select class="form-select form-select-sm rounded-0 status-selector" data-id="<?php echo $row['user_id'] ?>" <?php echo (int) $row['user_id'] === (int) $_SESSION['user_id'] ? 'disabled' : '' ?>>
                            <option value="1" <?php echo (int) $row['status'] === 1 ? 'selected' : '' ?>>Active</option>
                            <option value="0" <?php echo (int) $row['status'] === 0 ? 'selected' : '' ?>>Inactive</option>
                        </select>
                    </td>
                    <td class="py-1 px-2 text-center"><?php echo date("Y-m-d", strtotime($row['date_created'])) ?></td>
                    <td class="text-center py-1 px-2">
                        <div class="btn-group" role="group">
                            <button type="button" class="btn btn-success btn-sm rounded-0 py-0 save-access" data-id="<?php echo $row['user_id'] ?>">Save</button>
                            <button type="button" class="btn btn-primary btn-sm rounded-0 py-0 edit_data" data-id="<?php echo $row['user_id'] ?>">Edit</button>
                            <?php if((int) $row['user_id'] !== (int) $_SESSION['user_id']): ?>
                            <button type="button" class="btn btn-danger btn-sm rounded-0 py-0 delete_data" data-id="<?php echo $row['user_id'] ?>" data-name="<?php echo htmlspecialchars($row['fullname'], ENT_QUOTES) ?>">Delete</button>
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
        $('#create_new').click(function(){
            uni_modal('Add New User',"manage_user.php",'mid-large')
        })
        $('.edit_data').click(function(){
            uni_modal('Edit User Details',"manage_user.php?id="+$(this).attr('data-id'),'mid-large')
        })
        $('.delete_data').click(function(){
            _conf("Are you sure to delete <b>"+$(this).attr('data-name')+"</b> from the user list?",'delete_data',[$(this).attr('data-id')])
        })
        $('.save-access').click(function(){
            var id = $(this).attr('data-id')
            update_access(id)
        })
        $('table td,table th').addClass('align-middle')
        $('#user-table').dataTable({
            columnDefs: [
                { orderable: false, targets:[3,4,6] }
            ]
        })
    })
    function update_access(id){
        var row = $('.save-access[data-id="'+id+'"]').closest('tr')
        var roleId = row.find('.role-selector').val()
        var status = row.find('.status-selector').val()
        $.ajax({
            url:'./Actions.php?a=update_user_access',
            method:'POST',
            data:{id:id,role_id:roleId,status:status},
            dataType:'JSON',
            error:err=>{
                console.log(err)
                alert("An error occurred.")
            },
            success:function(resp){
                if(resp.status == 'success'){
                    location.reload()
                }else{
                    alert(resp.msg || "An error occurred.")
                }
            }
        })
    }
    function delete_data(id){
        $('#confirm_modal button').attr('disabled',true)
        $.ajax({
            url:'./Actions.php?a=delete_user',
            method:'POST',
            data:{id:id},
            dataType:'JSON',
            error:err=>{
                console.log(err)
                alert("An error occurred.")
                $('#confirm_modal button').attr('disabled',false)
            },
            success:function(resp){
                if(resp.status == 'success'){
                    location.reload()
                }else{
                    alert(resp.msg || "An error occurred.")
                    $('#confirm_modal button').attr('disabled',false)
                }
            }
        })
    }
</script>
