<?php 
require_once('auth.php');

Class Actions extends DBConnection{
    function __construct(){
        parent::__construct();
    }
    function __destruct(){
        parent::__destruct();
    }
    protected function clean($value){
        return trim((string) $value);
    }
    protected function validate_username($username){
        return (bool) preg_match('/^[A-Za-z0-9_.-]{3,50}$/', $username);
    }
    protected function validate_password($password, $require_strong = false){
        $password = (string) $password;
        if(strlen($password) < 8){
            return false;
        }
        if(!$require_strong){
            return true;
        }
        return preg_match('/[A-Z]/', $password) && preg_match('/[a-z]/', $password) && preg_match('/[0-9]/', $password);
    }
    protected function get_role_by_id($role_id){
        $stmt = $this->db->prepare("SELECT `role_id`, `name`, `slug`, `permissions`, `status` FROM `roles` WHERE `role_id` = ? LIMIT 1");
        if(!$stmt){
            return null;
        }
        $stmt->bind_param('i', $role_id);
        $stmt->execute();
        $result = $stmt->get_result();
        $role = $result ? $result->fetch_assoc() : null;
        $stmt->close();
        return $role ?: null;
    }
    protected function username_exists($username, $exclude_user_id = 0){
        $sql = "SELECT COUNT(`user_id`) as `total` FROM `user_list` WHERE `username` = ?";
        if($exclude_user_id > 0){
            $sql .= " AND `user_id` != ?";
        }
        $stmt = $this->db->prepare($sql);
        if(!$stmt){
            return false;
        }
        if($exclude_user_id > 0){
            $stmt->bind_param('si', $username, $exclude_user_id);
        }else{
            $stmt->bind_param('s', $username);
        }
        $stmt->execute();
        $result = $stmt->get_result();
        $count = $result ? (int) $result->fetch_assoc()['total'] : 0;
        $stmt->close();
        return $count > 0;
    }
    protected function save_setting_value($key, $value){
        $stmt = $this->db->prepare("INSERT INTO `system_settings` (`meta_key`, `meta_value`) VALUES (?, ?) ON DUPLICATE KEY UPDATE `meta_value` = VALUES(`meta_value`)");
        if(!$stmt){
            return false;
        }
        $stmt->bind_param('ss', $key, $value);
        $saved = $stmt->execute();
        $stmt->close();
        return $saved;
    }
    function login(){
        $username = $this->clean(isset($_POST['username']) ? $_POST['username'] : '');
        $password = isset($_POST['password']) ? (string) $_POST['password'] : '';

        if($username === '' || $password === ''){
            $resp['status'] = "failed";
            $resp['msg'] = "Username and password are required.";
            return json_encode($resp);
        }

        $stmt = $this->db->prepare("SELECT u.*, r.name as role_name, r.slug as role_slug, r.permissions, r.status as role_status
            FROM `user_list` u
            LEFT JOIN `roles` r ON r.role_id = u.role_id
            WHERE u.username = ?
            LIMIT 1");
        if(!$stmt){
            return json_encode(array('status' => 'failed', 'msg' => 'Unable to process login right now.'));
        }
        $stmt->bind_param('s', $username);
        $stmt->execute();
        $result = $stmt->get_result();
        $user = $result ? $result->fetch_assoc() : null;
        $stmt->close();

        if(!$user){
            $resp['status'] = "failed";
            $resp['msg'] = "Invalid username or password.";
        }elseif((int) $user['status'] !== 1){
            $resp['status'] = "failed";
            $resp['msg'] = "Your account is inactive. Please contact an administrator.";
        }elseif(isset($user['role_status']) && (int) $user['role_status'] !== 1){
            $resp['status'] = "failed";
            $resp['msg'] = "Your role is inactive. Please contact an administrator.";
        }else{
            $verified = false;
            if(!empty($user['password_hash']) && password_verify($password, $user['password_hash'])){
                $verified = true;
            }elseif(!empty($user['password']) && md5($password) === $user['password']){
                $verified = true;
                $new_hash = password_hash($password, PASSWORD_DEFAULT);
                $upgrade_stmt = $this->db->prepare("UPDATE `user_list` SET `password_hash` = ?, `password` = '' WHERE `user_id` = ?");
                if($upgrade_stmt){
                    $upgrade_stmt->bind_param('si', $new_hash, $user['user_id']);
                    $upgrade_stmt->execute();
                    $upgrade_stmt->close();
                }
                $user['password_hash'] = $new_hash;
                $user['password'] = '';
            }

            if(!$verified){
                $resp['status'] = "failed";
                $resp['msg'] = "Invalid username or password.";
                return json_encode($resp);
            }

            $user['type'] = isset($user['type']) ? (int) $user['type'] : get_role_type_value($user['role_slug']);
            $resp['status'] = "success";
            $resp['msg'] = "Login successfully.";
            hydrate_user_session($user);
        }
        return json_encode($resp);
    }
    function logout(){
        logout_and_redirect('./');
    }
    function save_user(){
        require_action_access('save_user');
        $id = isset($_POST['id']) ? (int) $_POST['id'] : 0;
        $fullname = $this->clean(isset($_POST['fullname']) ? $_POST['fullname'] : '');
        $username = $this->clean(isset($_POST['username']) ? $_POST['username'] : '');
        $role_id = isset($_POST['role_id']) ? (int) $_POST['role_id'] : 0;
        $status = isset($_POST['status']) ? (int) $_POST['status'] : 1;
        $password = isset($_POST['password']) ? (string) $_POST['password'] : '';

        if($fullname === '' || $username === ''){
            return json_encode(array('status' => 'failed', 'msg' => 'Full name and username are required.'));
        }
        if(!$this->validate_username($username)){
            return json_encode(array('status' => 'failed', 'msg' => 'Username must be 3-50 characters and contain only letters, numbers, dots, underscores, or hyphens.'));
        }
        if($role_id <= 0){
            return json_encode(array('status' => 'failed', 'msg' => 'Please select a valid role.'));
        }
        $role = $this->get_role_by_id($role_id);
        if(!$role || (int) $role['status'] !== 1){
            return json_encode(array('status' => 'failed', 'msg' => 'Selected role is invalid or inactive.'));
        }
        if($id === 0 && !$this->validate_password($password, true)){
            return json_encode(array('status' => 'failed', 'msg' => 'New users must have a strong password with at least 8 characters, including upper and lower case letters and a number.'));
        }
        if($password !== '' && !$this->validate_password($password, true)){
            return json_encode(array('status' => 'failed', 'msg' => 'Password must be at least 8 characters and include upper and lower case letters and a number.'));
        }
        if($this->username_exists($username, $id)){
            return json_encode(array('status' => 'failed', 'msg' => 'Username already exists.'));
        }
        if($id > 0 && $id === (int) $_SESSION['user_id'] && $status !== 1){
            return json_encode(array('status' => 'failed', 'msg' => 'You cannot deactivate your own account.'));
        }

        $type = get_role_type_value($role['slug']);
        $password_hash = $password !== '' ? password_hash($password, PASSWORD_DEFAULT) : null;

        if($id > 0){
            if($password_hash){
                $stmt = $this->db->prepare("UPDATE `user_list` SET `fullname` = ?, `username` = ?, `role_id` = ?, `type` = ?, `status` = ?, `password_hash` = ?, `password` = '' WHERE `user_id` = ?");
                if($stmt){
                    $stmt->bind_param('ssiiisi', $fullname, $username, $role_id, $type, $status, $password_hash, $id);
                }
            }else{
                $stmt = $this->db->prepare("UPDATE `user_list` SET `fullname` = ?, `username` = ?, `role_id` = ?, `type` = ?, `status` = ? WHERE `user_id` = ?");
                if($stmt){
                    $stmt->bind_param('ssiiii', $fullname, $username, $role_id, $type, $status, $id);
                }
            }
        }else{
            $stmt = $this->db->prepare("INSERT INTO `user_list` (`fullname`,`username`,`password`,`password_hash`,`type`,`role_id`,`status`) VALUES (?,?, '', ?,?,?,?)");
            if($stmt){
                $stmt->bind_param('sssiii', $fullname, $username, $password_hash, $type, $role_id, $status);
            }
        }

        if(!$stmt){
            return json_encode(array('status' => 'failed', 'msg' => 'Saving user failed. Please try again.'));
        }

        $save = $stmt->execute();
        $stmt->close();
        if($save){
            if($id > 0 && $id === (int) $_SESSION['user_id']){
                refresh_current_user_session($this->db, $id);
            }
            $resp['status'] = 'success';
            $resp['msg'] = $id > 0 ? 'User details successfully updated.' : 'New user successfully saved.';
        }else{
            $resp['status'] = 'failed';
            $resp['msg'] = 'Saving user details failed. Error: ' . $this->db->error;
        }
        return json_encode($resp);
    }
    function delete_user(){
        require_action_access('delete_user');
        $id = isset($_POST['id']) ? (int) $_POST['id'] : 0;
        if($id <= 0){
            return json_encode(array('status' => 'failed', 'msg' => 'Invalid user selected.'));
        }
        if($id === (int) $_SESSION['user_id']){
            return json_encode(array('status' => 'failed', 'msg' => 'You cannot delete your own account.'));
        }
        $stmt = $this->db->prepare("DELETE FROM `user_list` WHERE `user_id` = ?");
        if(!$stmt){
            return json_encode(array('status' => 'failed', 'msg' => 'Unable to delete user right now.'));
        }
        $stmt->bind_param('i', $id);
        $delete = $stmt->execute();
        $stmt->close();
        if($delete){
            $resp['status']='success';
            $_SESSION['flashdata']['type'] = 'success';
            $_SESSION['flashdata']['msg'] = 'User successfully deleted.';
        }else{
            $resp['status']='failed';
            $resp['msg']='Deleting user failed.';
            $resp['error']=$this->db->error;
        }
        return json_encode($resp);
    }
    function update_user_access(){
        require_action_access('update_user_access');
        $id = isset($_POST['id']) ? (int) $_POST['id'] : 0;
        $role_id = isset($_POST['role_id']) ? (int) $_POST['role_id'] : 0;
        $status = isset($_POST['status']) ? (int) $_POST['status'] : 1;

        if($id <= 0){
            return json_encode(array('status' => 'failed', 'msg' => 'Invalid user selected.'));
        }
        if($id === (int) $_SESSION['user_id'] && $status !== 1){
            return json_encode(array('status' => 'failed', 'msg' => 'You cannot deactivate your own account.'));
        }
        $role = $this->get_role_by_id($role_id);
        if(!$role || (int) $role['status'] !== 1){
            return json_encode(array('status' => 'failed', 'msg' => 'Selected role is invalid.'));
        }
        $type = get_role_type_value($role['slug']);
        $stmt = $this->db->prepare("UPDATE `user_list` SET `role_id` = ?, `type` = ?, `status` = ? WHERE `user_id` = ?");
        if(!$stmt){
            return json_encode(array('status' => 'failed', 'msg' => 'Unable to update user access.'));
        }
        $stmt->bind_param('iiii', $role_id, $type, $status, $id);
        $save = $stmt->execute();
        $stmt->close();

        if($save){
            if($id === (int) $_SESSION['user_id']){
                refresh_current_user_session($this->db, $id);
            }
            return json_encode(array('status' => 'success', 'msg' => 'User access updated successfully.'));
        }
        return json_encode(array('status' => 'failed', 'msg' => 'Updating user access failed.'));
    }
    function update_credentials(){
        $fullname = $this->clean(isset($_POST['fullname']) ? $_POST['fullname'] : '');
        $username = $this->clean(isset($_POST['username']) ? $_POST['username'] : '');
        $password = isset($_POST['password']) ? (string) $_POST['password'] : '';
        $old_password = isset($_POST['old_password']) ? (string) $_POST['old_password'] : '';
        $user_id = isset($_SESSION['user_id']) ? (int) $_SESSION['user_id'] : 0;

        if($user_id <= 0){
            return json_encode(array('status' => 'failed', 'msg' => 'Invalid session. Please login again.'));
        }
        if($fullname === '' || $username === ''){
            return json_encode(array('status' => 'failed', 'msg' => 'Full name and username are required.'));
        }
        if(!$this->validate_username($username)){
            return json_encode(array('status' => 'failed', 'msg' => 'Username must be 3-50 characters and contain only letters, numbers, dots, underscores, or hyphens.'));
        }
        if($this->username_exists($username, $user_id)){
            return json_encode(array('status' => 'failed', 'msg' => 'Username already exists.'));
        }
        if($password !== '' && !$this->validate_password($password, true)){
            return json_encode(array('status' => 'failed', 'msg' => 'Password must be at least 8 characters and include upper and lower case letters and a number.'));
        }

        $stmt = $this->db->prepare("SELECT `password`, `password_hash` FROM `user_list` WHERE `user_id` = ? LIMIT 1");
        if(!$stmt){
            return json_encode(array('status' => 'failed', 'msg' => 'Unable to validate your current password.'));
        }
        $stmt->bind_param('i', $user_id);
        $stmt->execute();
        $result = $stmt->get_result();
        $account = $result ? $result->fetch_assoc() : null;
        $stmt->close();

        if(!$account){
            return json_encode(array('status' => 'failed', 'msg' => 'Account not found.'));
        }

        $requires_old_password = ($password !== '' || $username !== $_SESSION['username']);
        if($requires_old_password){
            $old_password_valid = false;
            if(!empty($account['password_hash']) && password_verify($old_password, $account['password_hash'])){
                $old_password_valid = true;
            }elseif(!empty($account['password']) && md5($old_password) === $account['password']){
                $old_password_valid = true;
            }

            if(!$old_password_valid){
                return json_encode(array('status' => 'failed', 'msg' => 'Old password is incorrect.'));
            }
        }

        if($password !== ''){
            $password_hash = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $this->db->prepare("UPDATE `user_list` SET `fullname` = ?, `username` = ?, `password_hash` = ?, `password` = '' WHERE `user_id` = ?");
            if($stmt){
                $stmt->bind_param('sssi', $fullname, $username, $password_hash, $user_id);
            }
        }else{
            $stmt = $this->db->prepare("UPDATE `user_list` SET `fullname` = ?, `username` = ? WHERE `user_id` = ?");
            if($stmt){
                $stmt->bind_param('ssi', $fullname, $username, $user_id);
            }
        }

        if(!$stmt){
            return json_encode(array('status' => 'failed', 'msg' => 'Updating credentials failed.'));
        }
        $save = $stmt->execute();
        $stmt->close();
        if($save){
            refresh_current_user_session($this->db, $user_id);
            $resp['status'] = 'success';
            $_SESSION['flashdata']['type'] = 'success';
            $_SESSION['flashdata']['msg'] = 'Credential successfully updated.';
        }else{
            $resp['status'] = 'failed';
            $resp['msg'] = 'Updating credentials failed. Error: '.$this->db->error;
        }
        return json_encode($resp);
    }
    function save_settings(){
        require_action_access('save_settings');

        $shop_name = $this->clean(isset($_POST['shop_name']) ? $_POST['shop_name'] : '');
        $receipt_footer = $this->clean(isset($_POST['receipt_footer']) ? $_POST['receipt_footer'] : '');
        $receipt_footer_urdu = $this->clean(isset($_POST['receipt_footer_urdu']) ? $_POST['receipt_footer_urdu'] : '');
        $default_printer_type = isset($_POST['default_printer_type']) ? $this->clean($_POST['default_printer_type']) : 'browser';
        $thermal_paper_width = isset($_POST['thermal_paper_width']) ? (int) $_POST['thermal_paper_width'] : 80;
        $enable_urdu_font = isset($_POST['enable_urdu_font']) ? '1' : '0';
        $allow_urdu_ui_toggle = isset($_POST['allow_urdu_ui_toggle']) ? '1' : '0';

        if($shop_name === ''){
            return json_encode(array('status' => 'failed', 'msg' => 'Shop name is required.'));
        }
        if(!in_array($default_printer_type, array('browser', 'thermal'), true)){
            return json_encode(array('status' => 'failed', 'msg' => 'Invalid printer type selected.'));
        }
        if($thermal_paper_width <= 0){
            $thermal_paper_width = 80;
        }

        $save_map = array(
            'shop_name' => $shop_name,
            'receipt_footer' => $receipt_footer !== '' ? $receipt_footer : 'Thank you',
            'receipt_footer_urdu' => $receipt_footer_urdu !== '' ? $receipt_footer_urdu : 'شکریہ',
            'default_printer_type' => $default_printer_type,
            'thermal_paper_width' => (string) $thermal_paper_width,
            'enable_urdu_font' => $enable_urdu_font,
            'allow_urdu_ui_toggle' => $allow_urdu_ui_toggle
        );

        foreach($save_map as $key => $value){
            if(!$this->save_setting_value($key, $value)){
                return json_encode(array('status' => 'failed', 'msg' => 'Saving settings failed. Error: ' . $this->db->error));
            }
        }

        refresh_system_settings_cache($this->db);
        $_SESSION['flashdata']['type'] = 'success';
        $_SESSION['flashdata']['msg'] = 'Settings successfully updated.';

        return json_encode(array(
            'status' => 'success',
            'msg' => 'Settings successfully updated.'
        ));
    }
    function save_category(){
        extract($_POST);
        $data = "";
        foreach($_POST as $k => $v){
            if(!in_array($k,array('id'))){
                $v = addslashes(trim($v));
            if(empty($id)){
                $cols[] = "`{$k}`";
                $vals[] = "'{$v}'";
            }else{
                if(!empty($data)) $data .= ", ";
                $data .= " `{$k}` = '{$v}' ";
            }
            }
        }
        if(isset($cols) && isset($vals)){
            $cols_join = implode(",",$cols);
            $vals_join = implode(",",$vals);
        }
        if(empty($id)){
            $sql = "INSERT INTO `category_list` ({$cols_join}) VALUES ($vals_join)";
        }else{
            $sql = "UPDATE `category_list` set {$data} where category_id = '{$id}'";
        }
        @$check= $this->db->query("SELECT COUNT(category_id) as count from `category_list` where `name` = '{$name}' ".($id > 0 ? " and category_id != '{$id}'" : ""))->fetch_array()['count'];
        if(@$check> 0){
            $resp['status'] ='failed';
            $resp['msg'] = 'Category already exists.';
        }else{
            @$save = $this->db->query($sql);
            if($save){
                $resp['status']="success";
                if(empty($id))
                    $resp['msg'] = "Category successfully saved.";
                else
                    $resp['msg'] = "Category successfully updated.";
            }else{
                $resp['status']="failed";
                if(empty($id))
                    $resp['msg'] = "Saving New Category Failed.";
                else
                    $resp['msg'] = "Updating Category Failed.";
                $resp['error']=$this->db->error;
            }
        }
        return json_encode($resp);
    }
    function delete_category(){
        extract($_POST);

        @$update = $this->db->query("UPDATE `category_list` set `delete_flag` = 1 where category_id = '{$id}'");
        if($update){
            $resp['status']='success';
            $_SESSION['flashdata']['type'] = 'success';
            $_SESSION['flashdata']['msg'] = 'Category successfully deleted.';
        }else{
            $resp['status']='failed';
            $resp['error']=$this->db->error;
        }
        return json_encode($resp);
    }
    function save_product(){
        extract($_POST);
        $data = "";
        foreach($_POST as $k => $v){
            if(!in_array($k,array('id'))){
                $v = addslashes(trim($v));
            if(empty($id)){
                $cols[] = "`{$k}`";
                $vals[] = "'{$v}'";
            }else{
                if(!empty($data)) $data .= ", ";
                $data .= " `{$k}` = '{$v}' ";
            }
            }
        }
        if(isset($cols) && isset($vals)){
            $cols_join = implode(",",$cols);
            $vals_join = implode(",",$vals);
        }
        if(empty($id)){
            $sql = "INSERT INTO `product_list` ({$cols_join}) VALUES ($vals_join)";
        }else{
            $sql = "UPDATE `product_list` set {$data} where product_id = '{$id}'";
        }
        @$check= $this->db->query("SELECT COUNT(product_id) as count from `product_list` where `product_code` = '{$product_code}' and delete_flag = 0 ".($id > 0 ? " and product_id != '{$id}'" : ""))->fetch_array()['count'];
        @$check2= $this->db->query("SELECT COUNT(product_id) as count from `product_list` where `name` = '{$name}' and delete_flag = 0 ".($id > 0 ? " and product_id != '{$id}'" : ""))->fetch_array()['count'];
        if(@$check> 0){
            $resp['status'] ='failed';
            $resp['msg'] = 'Product Code already exists.';
        }elseif(@$check2 > 0){
            $resp['status'] ='failed';
            $resp['msg'] = 'Product Name already exists.';
        }else{
            @$save = $this->db->query($sql);
            if($save){
                $resp['status']="success";
                if(empty($id))
                    $resp['msg'] = "Product successfully saved.";
                else
                    $resp['msg'] = "Product successfully updated.";
            }else{
                $resp['status']="failed";
                if(empty($id))
                    $resp['msg'] = "Saving New Product Failed.";
                else
                    $resp['msg'] = "Updating Product Failed.";
                $resp['error']=$this->db->error;
            }
        }
        return json_encode($resp);
    }
    function delete_product(){
        extract($_POST);

        @$update = $this->db->query("UPDATE `product_list` set delete_flag = 1 where product_id = '{$id}'");
        if($update){
            $resp['status']='success';
            $_SESSION['flashdata']['type'] = 'success';
            $_SESSION['flashdata']['msg'] = 'Product successfully deleted.';
        }else{
            $resp['status']='failed';
            $resp['error']=$this->db->error;
        }
        return json_encode($resp);
    }
    function save_stock(){
        extract($_POST);
        $data = "";
        foreach($_POST as $k => $v){
            if(!in_array($k,array('id'))){
                $v = addslashes(trim($v));
            if(empty($id)){
                $cols[] = "`{$k}`";
                $vals[] = "'{$v}'";
            }else{
                if(!empty($data)) $data .= ", ";
                $data .= " `{$k}` = '{$v}' ";
            }
            }
        }
        if(isset($cols) && isset($vals)){
            $cols_join = implode(",",$cols);
            $vals_join = implode(",",$vals);
        }
        if(empty($id)){
            $sql = "INSERT INTO `stock_list` ({$cols_join}) VALUES ($vals_join)";
        }else{
            $sql = "UPDATE `stock_list` set {$data} where stock_id = '{$id}'";
        }
        
        @$save = $this->db->query($sql);
        if($save){
            $resp['status']="success";
            if(empty($id))
                $resp['msg'] = "Stock successfully saved.";
            else
                $resp['msg'] = "Stock successfully updated.";
        }else{
            $resp['status']="failed";
            if(empty($id))
                $resp['msg'] = "Saving New Stock Failed.";
            else
                $resp['msg'] = "Updating Stock Failed.";
            $resp['error']=$this->db->error;
        }
        return json_encode($resp);
    }
    function delete_stock(){
        extract($_POST);

        @$delete = $this->db->query("DELETE FROM `stock_list` where stock_id = '{$id}'");
        if($delete){
            $resp['status']='success';
            $_SESSION['flashdata']['type'] = 'success';
            $_SESSION['flashdata']['msg'] = 'Stock successfully deleted.';
        }else{
            $resp['status']='failed';
            $resp['error']=$this->db->error;
        }
        return json_encode($resp);
    }
    function save_transaction(){
        extract($_POST);
        $data = "";
        $receipt_no = time();
        $i = 0;
        while(true){
            $i++;
            $chk = $this->db->query("SELECT count(transaction_id) `count` FROM `transaction_list` where receipt_no = '{$receipt_no}' ")->fetch_array()['count'];
            if($chk > 0){
                $receipt_no = time().$i;
            }else{
                break;
            }
        }
        $_POST['receipt_no'] = $receipt_no;
        $_POST['user_id'] = $_SESSION['user_id'];
        foreach($_POST as $k => $v){
            if(!in_array($k,array('id')) && !is_array($_POST[$k])){
                $v = addslashes(trim($v));
            if(empty($id)){
                $cols[] = "`{$k}`";
                $vals[] = "'{$v}'";
            }else{
                if(!empty($data)) $data .= ", ";
                $data .= " `{$k}` = '{$v}' ";
            }
            }
        }
        if(isset($cols) && isset($vals)){
            $cols_join = implode(",",$cols);
            $vals_join = implode(",",$vals);
        }
        if(empty($id)){
            $sql = "INSERT INTO `transaction_list` ({$cols_join}) VALUES ($vals_join)";
        }else{
            $sql = "UPDATE `transaction_list` set {$data} where stock_id = '{$id}'";
        }
        
        @$save = $this->db->query($sql);
        if($save){
            $resp['status']="success";
            $_SESSION['flashdata']['type']="success";
            if(empty($id))
                $_SESSION['flashdata']['msg'] = "Transaction successfully saved.";
            else
                $_SESSION['flashdata']['msg'] = "Transaction successfully updated.";
            if(empty($id))
            $last_id = $this->db->insert_id;
                $tid = empty($id) ? $last_id : $id;
            $data ="";
            foreach($product_id as $k => $v){
                if(!empty($data)) $data .=",";
                $data .= "('{$tid}','{$v}','{$quantity[$k]}','{$price[$k]}')";
            }
            if(!empty($data))
            $this->db->query("DELETE FROM transaction_items where transaction_id = '{$tid}'");
            $sql = "INSERT INTO transaction_items (`transaction_id`,`product_id`,`quantity`,`price`) VALUES {$data}";
            $save = $this->db->query($sql);
            $resp['transaction_id'] = $tid;
        }else{
            $resp['status']="failed";
            if(empty($id))
                $resp['msg'] = "Saving New Transaction Failed.";
            else
                $resp['msg'] = "Updating Transaction Failed.";
            $resp['error']=$this->db->error;
        }
        return json_encode($resp);
    }
    function delete_transaction(){
        extract($_POST);

        @$delete = $this->db->query("DELETE FROM `transaction_list` where transaction_id = '{$id}'");
        if($delete){
            $resp['status']='success';
            $_SESSION['flashdata']['type'] = 'success';
            $_SESSION['flashdata']['msg'] = 'Transaction successfully deleted.';
        }else{
            $resp['status']='failed';
            $resp['error']=$this->db->error;
        }
        return json_encode($resp);
    }
}
$a = isset($_GET['a']) ?$_GET['a'] : '';
$action = new Actions();
switch($a){
    case 'login':
        echo $action->login();
    break;
    case 'customer_login':
        echo $action->customer_login();
    break;
    case 'logout':
        echo $action->logout();
    break;
    case 'customer_logout':
        echo $action->customer_logout();
    break;
    case 'save_user':
        echo $action->save_user();
    break;
    case 'delete_user':
        echo $action->delete_user();
    break;
    case 'update_user_access':
        echo $action->update_user_access();
    break;
    case 'update_credentials':
        echo $action->update_credentials();
    break;
    case 'save_settings':
        echo $action->save_settings();
    break;
    case 'save_category':
        echo $action->save_category();
    break;
    case 'delete_category':
        echo $action->delete_category();
    break;
    case 'save_product':
        echo $action->save_product();
    break;
    case 'delete_product':
        echo $action->delete_product();
    break;
    case 'save_stock':
        echo $action->save_stock();
    break;
    case 'delete_stock':
        echo $action->delete_stock();
    break;
    case 'save_transaction':
        echo $action->save_transaction();
    break;
    case 'delete_transaction':
        echo $action->delete_transaction();
    break;
    default:
    // default action here
    break;
}
