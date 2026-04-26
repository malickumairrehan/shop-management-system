<?php
require_once('auth.php');
ensure_authenticated($conn);
if(!has_permission('users.manage')){
    exit('<div class="alert alert-danger mb-0">You are not authorized to manage users.</div>');
}

$user_id = 0;
$fullname = '';
$username = '';
$role_id = '';
$status = 1;

if(isset($_GET['id'])){
    $edit_id = (int) $_GET['id'];
    $stmt = $conn->prepare("SELECT `user_id`, `fullname`, `username`, `role_id`, `status` FROM `user_list` WHERE `user_id` = ? LIMIT 1");
    if($stmt){
        $stmt->bind_param('i', $edit_id);
        $stmt->execute();
        $result = $stmt->get_result();
        $user = $result ? $result->fetch_assoc() : null;
        $stmt->close();
        if($user){
            $user_id = (int) $user['user_id'];
            $fullname = $user['fullname'];
            $username = $user['username'];
            $role_id = (int) $user['role_id'];
            $status = (int) $user['status'];
        }
    }
}

$roles = array();
$role_query = $conn->query("SELECT `role_id`, `name`, `slug` FROM `roles` WHERE `status` = 1 ORDER BY FIELD(`slug`, 'admin', 'manager', 'user'), `name` ASC");
while($role_query && $row = $role_query->fetch_assoc()){
    $roles[] = $row;
}
?>
<div class="container-fluid">
    <form action="" id="user-form">
        <input type="hidden" name="id" value="<?php echo $user_id > 0 ? $user_id : '' ?>">
        <div class="form-group mb-2">
            <label for="fullname" class="control-label">Full Name</label>
            <input type="text" name="fullname" id="fullname" required class="form-control form-control-sm rounded-0" value="<?php echo htmlspecialchars($fullname, ENT_QUOTES) ?>">
        </div>
        <div class="form-group mb-2">
            <label for="username" class="control-label">Username</label>
            <input type="text" name="username" id="username" required class="form-control form-control-sm rounded-0" value="<?php echo htmlspecialchars($username, ENT_QUOTES) ?>">
            <small class="text-muted">3-50 characters. Letters, numbers, dots, underscores, and hyphens only.</small>
        </div>
        <div class="form-group mb-2">
            <label for="role_id" class="control-label">Role</label>
            <select name="role_id" id="role_id" class="form-select form-select-sm rounded-0" required>
                <option value="" disabled <?php echo $role_id === '' ? 'selected' : '' ?>>Select Role</option>
                <?php foreach($roles as $role): ?>
                <option value="<?php echo $role['role_id'] ?>" <?php echo (string) $role_id === (string) $role['role_id'] ? 'selected' : '' ?>>
                    <?php echo htmlspecialchars($role['name'], ENT_QUOTES) ?>
                </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="form-group mb-2">
            <label for="status" class="control-label">Status</label>
            <select name="status" id="status" class="form-select form-select-sm rounded-0" required>
                <option value="1" <?php echo $status === 1 ? 'selected' : '' ?>>Active</option>
                <option value="0" <?php echo $status === 0 ? 'selected' : '' ?>>Inactive</option>
            </select>
        </div>
        <div class="form-group mb-2">
            <label for="password" class="control-label"><?php echo $user_id > 0 ? 'Reset Password' : 'Password' ?></label>
            <input type="password" name="password" id="password" <?php echo $user_id > 0 ? '' : 'required' ?> class="form-control form-control-sm rounded-0" value="">
            <small class="text-muted">
                <?php echo $user_id > 0 ? 'Leave blank to keep the current password.' : 'Use at least 8 characters with upper/lower case letters and a number.' ?>
            </small>
        </div>
    </form>
</div>

<script>
    $(function(){
        $('#user-form').submit(function(e){
            e.preventDefault();
            $('.pop_msg').remove()
            var _this = $(this)
            var _el = $('<div>')
            _el.addClass('pop_msg')
            $('#uni_modal button').attr('disabled',true)
            $('#uni_modal button[type="submit"]').text('Submitting...')
            $.ajax({
                url:'./Actions.php?a=save_user',
                method:'POST',
                data:$(this).serialize(),
                dataType:'JSON',
                error:err=>{
                    console.log(err)
                    _el.addClass('alert alert-danger')
                    _el.text("An error occurred.")
                    _this.prepend(_el)
                    _el.show('slow')
                    $('#uni_modal button').attr('disabled',false)
                    $('#uni_modal button[type="submit"]').text('Save')
                },
                success:function(resp){
                    if(resp.status == 'success'){
                        _el.addClass('alert alert-success')
                        $('#uni_modal').on('hide.bs.modal',function(){
                            location.reload()
                        })
                        if("<?php echo $user_id ?>" == "0"){
                            _this.get(0).reset();
                        }
                    }else{
                        _el.addClass('alert alert-danger')
                    }
                    _el.text(resp.msg)

                    _el.hide()
                    _this.prepend(_el)
                    _el.show('slow')
                    $('#uni_modal button').attr('disabled',false)
                    $('#uni_modal button[type="submit"]').text('Save')
                }
            })
        })
    })
</script>
