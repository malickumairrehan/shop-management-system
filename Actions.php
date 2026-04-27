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
    protected function generate_receipt_no(){
        $receipt_no = (string) time();
        $suffix = 0;
        while(true){
            $check_stmt = $this->db->prepare("SELECT COUNT(transaction_id) as total FROM `transaction_list` WHERE `receipt_no` = ?");
            if(!$check_stmt){
                return $receipt_no;
            }
            $check_stmt->bind_param('s', $receipt_no);
            $check_stmt->execute();
            $result = $check_stmt->get_result();
            $exists = $result ? (int) $result->fetch_assoc()['total'] : 0;
            $check_stmt->close();
            if($exists <= 0){
                return $receipt_no;
            }
            $suffix++;
            $receipt_no = (string) time() . $suffix;
        }
    }
    protected function get_customer_available_points($customer_id){
        $stmt = $this->db->prepare("SELECT COALESCE(SUM(points), 0) as total_points FROM loyalty_points WHERE customer_id = ?");
        if(!$stmt){
            return 0;
        }
        $stmt->bind_param('i', $customer_id);
        $stmt->execute();
        $result = $stmt->get_result();
        $points = $result ? (float) $result->fetch_assoc()['total_points'] : 0;
        $stmt->close();
        return $points > 0 ? $points : 0;
    }
    protected function adjust_store_inventory($store_id, $product_id, $quantity_change){
        $stmt = $this->db->prepare("SELECT inventory_id, quantity, reorder_level FROM store_inventory WHERE store_id = ? AND product_id = ? LIMIT 1");
        if(!$stmt){
            return array('status' => false, 'msg' => 'Unable to validate store inventory.');
        }
        $stmt->bind_param('ii', $store_id, $product_id);
        $stmt->execute();
        $result = $stmt->get_result();
        $inventory = $result ? $result->fetch_assoc() : null;
        $stmt->close();

        if(!$inventory){
            return array('status' => false, 'msg' => 'Selected store inventory record was not found.');
        }

        $new_quantity = (float) $inventory['quantity'] + (float) $quantity_change;
        if($new_quantity < 0){
            return array('status' => false, 'msg' => 'Insufficient stock for one or more items in the selected store.');
        }

        $suggested = max(((float) $inventory['reorder_level']) - $new_quantity, 0);
        $update_stmt = $this->db->prepare("UPDATE store_inventory SET quantity = ?, suggested_reorder_qty = ? WHERE inventory_id = ?");
        if(!$update_stmt){
            return array('status' => false, 'msg' => 'Unable to update store inventory.');
        }
        $inventory_id = (int) $inventory['inventory_id'];
        $update_stmt->bind_param('ddi', $new_quantity, $suggested, $inventory_id);
        $saved = $update_stmt->execute();
        $update_stmt->close();

        return $saved ? array('status' => true) : array('status' => false, 'msg' => 'Unable to update store inventory.');
    }
    function save_transaction(){
        require_action_access('save_transaction');

        $product_ids = isset($_POST['product_id']) && is_array($_POST['product_id']) ? $_POST['product_id'] : array();
        $quantities = isset($_POST['quantity']) && is_array($_POST['quantity']) ? $_POST['quantity'] : array();
        $prices = isset($_POST['price']) && is_array($_POST['price']) ? $_POST['price'] : array();
        $subtotal = isset($_POST['subtotal']) ? (float) $_POST['subtotal'] : 0;
        $discount_amount = isset($_POST['discount_amount']) ? (float) $_POST['discount_amount'] : 0;
        $total = isset($_POST['total']) ? (float) $_POST['total'] : 0;
        $tendered_amount = isset($_POST['tendered_amount']) ? (float) $_POST['tendered_amount'] : 0;
        $change = isset($_POST['change']) ? (float) $_POST['change'] : 0;
        $customer_id = isset($_POST['customer_id']) && $_POST['customer_id'] !== '' ? (int) $_POST['customer_id'] : null;
        $store_id = isset($_POST['store_id']) ? (int) $_POST['store_id'] : 0;
        $points_redeemed = isset($_POST['points_redeemed']) ? (float) $_POST['points_redeemed'] : 0;
        $points_earned = isset($_POST['points_earned']) ? (float) $_POST['points_earned'] : 0;
        $user_id = (int) $_SESSION['user_id'];

        if($store_id <= 0){
            return json_encode(array('status' => 'failed', 'msg' => 'Please select a valid store.'));
        }
        if(empty($product_ids) || count($product_ids) !== count($quantities) || count($product_ids) !== count($prices)){
            return json_encode(array('status' => 'failed', 'msg' => 'Transaction items are invalid.'));
        }
        if($total < 0 || $subtotal < 0 || $discount_amount < 0){
            return json_encode(array('status' => 'failed', 'msg' => 'Transaction totals are invalid.'));
        }

        if($customer_id){
            $customer_stmt = $this->db->prepare("SELECT customer_id, status FROM customers WHERE customer_id = ? LIMIT 1");
            if(!$customer_stmt){
                return json_encode(array('status' => 'failed', 'msg' => 'Unable to validate customer.'));
            }
            $customer_stmt->bind_param('i', $customer_id);
            $customer_stmt->execute();
            $customer_result = $customer_stmt->get_result();
            $customer = $customer_result ? $customer_result->fetch_assoc() : null;
            $customer_stmt->close();
            if(!$customer || (int) $customer['status'] !== 1){
                return json_encode(array('status' => 'failed', 'msg' => 'Selected customer is invalid or inactive.'));
            }
        }else{
            $customer_id = null;
            $points_redeemed = 0;
            $points_earned = 0;
        }

        $available_points = $customer_id ? $this->get_customer_available_points($customer_id) : 0;
        if($points_redeemed > $available_points){
            return json_encode(array('status' => 'failed', 'msg' => 'Redeemed loyalty points exceed the customer balance.'));
        }

        $line_items = array();
        foreach($product_ids as $index => $product_id){
            $product_id = (int) $product_id;
            $quantity = isset($quantities[$index]) ? (float) $quantities[$index] : 0;
            $price = isset($prices[$index]) ? (float) $prices[$index] : 0;
            if($product_id <= 0 || $quantity <= 0 || $price < 0){
                return json_encode(array('status' => 'failed', 'msg' => 'One or more transaction items are invalid.'));
            }

            $inventory_stmt = $this->db->prepare("SELECT si.quantity, p.name FROM store_inventory si INNER JOIN product_list p ON p.product_id = si.product_id WHERE si.store_id = ? AND si.product_id = ? LIMIT 1");
            if(!$inventory_stmt){
                return json_encode(array('status' => 'failed', 'msg' => 'Unable to validate inventory.'));
            }
            $inventory_stmt->bind_param('ii', $store_id, $product_id);
            $inventory_stmt->execute();
            $inventory_result = $inventory_stmt->get_result();
            $inventory = $inventory_result ? $inventory_result->fetch_assoc() : null;
            $inventory_stmt->close();
            if(!$inventory){
                return json_encode(array('status' => 'failed', 'msg' => 'A selected product is not available in the chosen store.'));
            }
            if((float) $inventory['quantity'] < $quantity){
                return json_encode(array('status' => 'failed', 'msg' => 'Insufficient stock for ' . $inventory['name'] . ' in the selected store.'));
            }
            $line_items[] = array(
                'product_id' => $product_id,
                'quantity' => $quantity,
                'price' => $price
            );
        }

        $receipt_no = $this->generate_receipt_no();
        $this->db->begin_transaction();

        try{
            if($customer_id === null){
                $transaction_stmt = $this->db->prepare("INSERT INTO `transaction_list` (`receipt_no`, `subtotal`, `total`, `discount_amount`, `points_earned`, `points_redeemed`, `tendered_amount`, `change`, `customer_id`, `store_id`, `user_id`) VALUES (?, ?, ?, ?, ?, ?, ?, ?, NULL, ?, ?)");
                if(!$transaction_stmt){
                    throw new Exception('Unable to save transaction header.');
                }
                $transaction_stmt->bind_param('sdddddddii', $receipt_no, $subtotal, $total, $discount_amount, $points_earned, $points_redeemed, $tendered_amount, $change, $store_id, $user_id);
                $saved = $transaction_stmt->execute();
                $transaction_stmt->close();
            }else{
                $transaction_stmt = $this->db->prepare("INSERT INTO `transaction_list` (`receipt_no`, `subtotal`, `total`, `discount_amount`, `points_earned`, `points_redeemed`, `tendered_amount`, `change`, `customer_id`, `store_id`, `user_id`) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
                if(!$transaction_stmt){
                    throw new Exception('Unable to save transaction header.');
                }
                $transaction_stmt->bind_param('sddddddiiii', $receipt_no, $subtotal, $total, $discount_amount, $points_earned, $points_redeemed, $tendered_amount, $change, $customer_id, $store_id, $user_id);
                $saved = $transaction_stmt->execute();
                $transaction_stmt->close();
            }
            if(!$saved){
                throw new Exception('Saving new transaction failed.');
            }

            $transaction_id = (int) $this->db->insert_id;
            $item_stmt = $this->db->prepare("INSERT INTO `transaction_items` (`transaction_id`,`product_id`,`quantity`,`price`) VALUES (?,?,?,?)");
            if(!$item_stmt){
                throw new Exception('Unable to save transaction items.');
            }
            foreach($line_items as $item){
                $item_stmt->bind_param('iidd', $transaction_id, $item['product_id'], $item['quantity'], $item['price']);
                if(!$item_stmt->execute()){
                    $item_stmt->close();
                    throw new Exception('Unable to save one or more transaction items.');
                }
                $inventory_update = $this->adjust_store_inventory($store_id, $item['product_id'], -1 * $item['quantity']);
                if(!$inventory_update['status']){
                    $item_stmt->close();
                    throw new Exception($inventory_update['msg']);
                }
            }
            $item_stmt->close();

            if($customer_id && $points_redeemed > 0){
                $redeem_stmt = $this->db->prepare("INSERT INTO loyalty_points (`customer_id`,`transaction_id`,`points`,`entry_type`,`remarks`) VALUES (?, ?, ?, 'redeem', ?)");
                if(!$redeem_stmt){
                    throw new Exception('Unable to save redeemed loyalty points.');
                }
                $redeem_points = -1 * abs($points_redeemed);
                $redeem_remarks = 'Points redeemed during sale #' . $receipt_no;
                $redeem_stmt->bind_param('iids', $customer_id, $transaction_id, $redeem_points, $redeem_remarks);
                if(!$redeem_stmt->execute()){
                    $redeem_stmt->close();
                    throw new Exception('Unable to save redeemed loyalty points.');
                }
                $redeem_stmt->close();
            }

            if($customer_id && $points_earned > 0){
                $earn_stmt = $this->db->prepare("INSERT INTO loyalty_points (`customer_id`,`transaction_id`,`points`,`entry_type`,`remarks`) VALUES (?, ?, ?, 'earn', ?)");
                if(!$earn_stmt){
                    throw new Exception('Unable to save earned loyalty points.');
                }
                $earn_remarks = 'Points earned from sale #' . $receipt_no;
                $earn_stmt->bind_param('iids', $customer_id, $transaction_id, $points_earned, $earn_remarks);
                if(!$earn_stmt->execute()){
                    $earn_stmt->close();
                    throw new Exception('Unable to save earned loyalty points.');
                }
                $earn_stmt->close();
            }

            $staff_stmt = $this->db->prepare("SELECT staff_id FROM staff_profiles WHERE user_id = ? LIMIT 1");
            if($staff_stmt){
                $staff_stmt->bind_param('i', $user_id);
                $staff_stmt->execute();
                $staff_result = $staff_stmt->get_result();
                $staff_profile = $staff_result ? $staff_result->fetch_assoc() : null;
                $staff_stmt->close();
                if($staff_profile){
                    $staff_id = (int) $staff_profile['staff_id'];
                    $metric_date = date('Y-m-d');
                    $metric_stmt = $this->db->prepare("INSERT INTO performance_metrics (`staff_id`,`store_id`,`metric_date`,`sales_amount`,`transactions_count`,`attendance_score`,`notes`) VALUES (?, ?, ?, ?, 1, 0, 'Auto-generated from POS sale') ON DUPLICATE KEY UPDATE `sales_amount` = `sales_amount` + VALUES(`sales_amount`), `transactions_count` = `transactions_count` + 1");
                    if($metric_stmt){
                        $metric_stmt->bind_param('iisd', $staff_id, $store_id, $metric_date, $total);
                        $metric_stmt->execute();
                        $metric_stmt->close();
                    }
                }
            }

            $this->db->commit();
            $_SESSION['flashdata']['type'] = 'success';
            $_SESSION['flashdata']['msg'] = 'Transaction successfully saved.';
            return json_encode(array(
                'status' => 'success',
                'msg' => 'Transaction successfully saved.',
                'transaction_id' => $transaction_id
            ));
        }catch(Exception $e){
            $this->db->rollback();
            return json_encode(array(
                'status' => 'failed',
                'msg' => $e->getMessage(),
                'error' => $this->db->error
            ));
        }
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
