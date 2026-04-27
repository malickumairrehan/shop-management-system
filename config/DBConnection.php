<?php

require_once __DIR__ . '/bootstrap.php';

class DBConnection{
    protected $db;
    function __construct(){
        $db_host = Env::get('DB_HOST', '127.0.0.1');
        $db_port = (int) Env::get('DB_PORT', '3306');
        $db_name = Env::get('DB_NAME', 'bsms_db');
        $db_user = Env::get('DB_USER', 'root');
        $db_pass = Env::get('DB_PASS', '');

        $this->db = @new mysqli($db_host, $db_user, $db_pass, $db_name, $db_port);
        if(!$this->db){
            die('Database Connection Failes. Error: '.$this->db->error);
        }
        $this->db->set_charset('utf8mb4');
        $this->initialize_schema();

    }
    function db_connect(){
        return $this->db;
    }
    protected function initialize_schema(){
        $this->db->query("CREATE TABLE IF NOT EXISTS `roles` (
            `role_id` int(30) NOT NULL AUTO_INCREMENT,
            `name` varchar(100) NOT NULL,
            `slug` varchar(100) NOT NULL,
            `description` text DEFAULT NULL,
            `permissions` longtext DEFAULT NULL,
            `status` tinyint(1) NOT NULL DEFAULT 1,
            `date_created` timestamp NOT NULL DEFAULT current_timestamp(),
            `date_updated` datetime DEFAULT NULL ON UPDATE current_timestamp(),
            PRIMARY KEY (`role_id`),
            UNIQUE KEY `uniq_role_slug` (`slug`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

        $role_columns = array();
        $role_columns_query = $this->db->query("SHOW COLUMNS FROM `roles`");
        while($role_columns_query && $column = $role_columns_query->fetch_assoc()){
            $role_columns[] = $column['Field'];
        }
        if(!in_array('permissions', $role_columns)){
            $this->db->query("ALTER TABLE `roles` ADD COLUMN `permissions` longtext DEFAULT NULL AFTER `description`");
        }
        if(!in_array('status', $role_columns)){
            $this->db->query("ALTER TABLE `roles` ADD COLUMN `status` tinyint(1) NOT NULL DEFAULT 1 AFTER `permissions`");
        }
        if(!in_array('date_created', $role_columns)){
            $this->db->query("ALTER TABLE `roles` ADD COLUMN `date_created` timestamp NOT NULL DEFAULT current_timestamp() AFTER `status`");
        }
        if(!in_array('date_updated', $role_columns)){
            $this->db->query("ALTER TABLE `roles` ADD COLUMN `date_updated` datetime DEFAULT NULL ON UPDATE current_timestamp() AFTER `date_created`");
        }

        $user_columns = array();
        $user_columns_query = $this->db->query("SHOW COLUMNS FROM `user_list`");
        while($user_columns_query && $column = $user_columns_query->fetch_assoc()){
            $user_columns[] = $column['Field'];
        }
        if(!in_array('role_id', $user_columns)){
            $this->db->query("ALTER TABLE `user_list` ADD COLUMN `role_id` int(30) DEFAULT NULL AFTER `type`");
        }
        if(!in_array('password_hash', $user_columns)){
            $this->db->query("ALTER TABLE `user_list` ADD COLUMN `password_hash` varchar(255) DEFAULT NULL AFTER `password`");
        }

        $product_columns = array();
        $product_columns_query = $this->db->query("SHOW COLUMNS FROM `product_list`");
        while($product_columns_query && $column = $product_columns_query->fetch_assoc()){
            $product_columns[] = $column['Field'];
        }
        if(!in_array('name_urdu', $product_columns)){
            $this->db->query("ALTER TABLE `product_list` ADD COLUMN `name_urdu` text DEFAULT NULL AFTER `name`");
        }
        if(!in_array('cost', $product_columns)){
            $this->db->query("ALTER TABLE `product_list` ADD COLUMN `cost` double NOT NULL DEFAULT 0 AFTER `price`");
        }

        $stock_columns = array();
        $stock_columns_query = $this->db->query("SHOW COLUMNS FROM `stock_list`");
        while($stock_columns_query && $column = $stock_columns_query->fetch_assoc()){
            $stock_columns[] = $column['Field'];
        }

        $transaction_columns = array();
        $transaction_columns_query = $this->db->query("SHOW COLUMNS FROM `transaction_list`");
        while($transaction_columns_query && $column = $transaction_columns_query->fetch_assoc()){
            $transaction_columns[] = $column['Field'];
        }

        $this->db->query("CREATE TABLE IF NOT EXISTS `system_settings` (
            `setting_id` int(30) NOT NULL AUTO_INCREMENT,
            `meta_key` varchar(100) NOT NULL,
            `meta_value` longtext DEFAULT NULL,
            `date_created` timestamp NOT NULL DEFAULT current_timestamp(),
            `date_updated` datetime DEFAULT NULL ON UPDATE current_timestamp(),
            PRIMARY KEY (`setting_id`),
            UNIQUE KEY `uniq_meta_key` (`meta_key`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

        $this->db->query("CREATE TABLE IF NOT EXISTS `stores` (
            `store_id` int(30) NOT NULL AUTO_INCREMENT,
            `store_code` varchar(50) NOT NULL,
            `name` varchar(150) NOT NULL,
            `phone` varchar(50) DEFAULT NULL,
            `email` varchar(150) DEFAULT NULL,
            `address` text DEFAULT NULL,
            `manager_name` varchar(150) DEFAULT NULL,
            `status` tinyint(1) NOT NULL DEFAULT 1,
            `date_created` timestamp NOT NULL DEFAULT current_timestamp(),
            `date_updated` datetime DEFAULT NULL ON UPDATE current_timestamp(),
            PRIMARY KEY (`store_id`),
            UNIQUE KEY `uniq_store_code` (`store_code`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

        $this->db->query("CREATE TABLE IF NOT EXISTS `customers` (
            `customer_id` int(30) NOT NULL AUTO_INCREMENT,
            `customer_code` varchar(50) NOT NULL,
            `name` varchar(150) NOT NULL,
            `phone` varchar(50) DEFAULT NULL,
            `email` varchar(150) DEFAULT NULL,
            `address` text DEFAULT NULL,
            `status` tinyint(1) NOT NULL DEFAULT 1,
            `date_created` timestamp NOT NULL DEFAULT current_timestamp(),
            `date_updated` datetime DEFAULT NULL ON UPDATE current_timestamp(),
            PRIMARY KEY (`customer_id`),
            UNIQUE KEY `uniq_customer_code` (`customer_code`),
            KEY `idx_customer_phone` (`phone`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

        $this->db->query("CREATE TABLE IF NOT EXISTS `loyalty_points` (
            `loyalty_id` int(30) NOT NULL AUTO_INCREMENT,
            `customer_id` int(30) NOT NULL,
            `transaction_id` int(30) DEFAULT NULL,
            `points` double NOT NULL DEFAULT 0,
            `entry_type` varchar(30) NOT NULL DEFAULT 'earn',
            `remarks` text DEFAULT NULL,
            `date_created` timestamp NOT NULL DEFAULT current_timestamp(),
            PRIMARY KEY (`loyalty_id`),
            KEY `idx_loyalty_customer_id` (`customer_id`),
            KEY `idx_loyalty_transaction_id` (`transaction_id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

        $this->db->query("CREATE TABLE IF NOT EXISTS `staff_profiles` (
            `staff_id` int(30) NOT NULL AUTO_INCREMENT,
            `user_id` int(30) DEFAULT NULL,
            `store_id` int(30) DEFAULT NULL,
            `name` varchar(150) NOT NULL,
            `role_title` varchar(100) NOT NULL,
            `salary` double NOT NULL DEFAULT 0,
            `contact_no` varchar(50) DEFAULT NULL,
            `email` varchar(150) DEFAULT NULL,
            `address` text DEFAULT NULL,
            `status` tinyint(1) NOT NULL DEFAULT 1,
            `date_created` timestamp NOT NULL DEFAULT current_timestamp(),
            `date_updated` datetime DEFAULT NULL ON UPDATE current_timestamp(),
            PRIMARY KEY (`staff_id`),
            KEY `idx_staff_user_id` (`user_id`),
            KEY `idx_staff_store_id` (`store_id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

        $this->db->query("CREATE TABLE IF NOT EXISTS `staff_shifts` (
            `shift_id` int(30) NOT NULL AUTO_INCREMENT,
            `staff_id` int(30) NOT NULL,
            `store_id` int(30) DEFAULT NULL,
            `shift_date` date NOT NULL,
            `start_time` time NOT NULL,
            `end_time` time NOT NULL,
            `notes` text DEFAULT NULL,
            `status` varchar(30) NOT NULL DEFAULT 'scheduled',
            `date_created` timestamp NOT NULL DEFAULT current_timestamp(),
            PRIMARY KEY (`shift_id`),
            KEY `idx_shift_staff_date` (`staff_id`,`shift_date`),
            KEY `idx_shift_store_id` (`store_id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

        $this->db->query("CREATE TABLE IF NOT EXISTS `attendance_logs` (
            `attendance_id` int(30) NOT NULL AUTO_INCREMENT,
            `staff_id` int(30) NOT NULL,
            `shift_id` int(30) DEFAULT NULL,
            `store_id` int(30) DEFAULT NULL,
            `attendance_date` date NOT NULL,
            `check_in` datetime DEFAULT NULL,
            `check_out` datetime DEFAULT NULL,
            `status` varchar(30) NOT NULL DEFAULT 'present',
            `remarks` text DEFAULT NULL,
            `date_created` timestamp NOT NULL DEFAULT current_timestamp(),
            PRIMARY KEY (`attendance_id`),
            KEY `idx_attendance_staff_date` (`staff_id`,`attendance_date`),
            KEY `idx_attendance_store_id` (`store_id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

        $this->db->query("CREATE TABLE IF NOT EXISTS `performance_metrics` (
            `metric_id` int(30) NOT NULL AUTO_INCREMENT,
            `staff_id` int(30) NOT NULL,
            `store_id` int(30) DEFAULT NULL,
            `metric_date` date NOT NULL,
            `sales_amount` double NOT NULL DEFAULT 0,
            `transactions_count` int(30) NOT NULL DEFAULT 0,
            `attendance_score` double NOT NULL DEFAULT 0,
            `notes` text DEFAULT NULL,
            `date_created` timestamp NOT NULL DEFAULT current_timestamp(),
            PRIMARY KEY (`metric_id`),
            UNIQUE KEY `uniq_staff_metric_date` (`staff_id`,`metric_date`),
            KEY `idx_metric_store_id` (`store_id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

        $this->db->query("CREATE TABLE IF NOT EXISTS `store_inventory` (
            `inventory_id` int(30) NOT NULL AUTO_INCREMENT,
            `store_id` int(30) NOT NULL,
            `product_id` int(30) NOT NULL,
            `quantity` double NOT NULL DEFAULT 0,
            `reorder_level` double NOT NULL DEFAULT 0,
            `suggested_reorder_qty` double NOT NULL DEFAULT 0,
            `date_created` timestamp NOT NULL DEFAULT current_timestamp(),
            `date_updated` datetime DEFAULT NULL ON UPDATE current_timestamp(),
            PRIMARY KEY (`inventory_id`),
            UNIQUE KEY `uniq_store_product` (`store_id`,`product_id`),
            KEY `idx_inventory_product_id` (`product_id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

        $this->db->query("CREATE TABLE IF NOT EXISTS `stock_transfers` (
            `transfer_id` int(30) NOT NULL AUTO_INCREMENT,
            `product_id` int(30) NOT NULL,
            `from_store_id` int(30) NOT NULL,
            `to_store_id` int(30) NOT NULL,
            `quantity` double NOT NULL DEFAULT 0,
            `transfer_date` datetime NOT NULL DEFAULT current_timestamp(),
            `status` varchar(30) NOT NULL DEFAULT 'completed',
            `remarks` text DEFAULT NULL,
            `created_by` int(30) DEFAULT NULL,
            PRIMARY KEY (`transfer_id`),
            KEY `idx_transfer_product_id` (`product_id`),
            KEY `idx_transfer_from_store` (`from_store_id`),
            KEY `idx_transfer_to_store` (`to_store_id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

        $this->db->query("CREATE TABLE IF NOT EXISTS `suppliers` (
            `supplier_id` int(30) NOT NULL AUTO_INCREMENT,
            `supplier_code` varchar(50) NOT NULL,
            `name` varchar(150) NOT NULL,
            `company` varchar(150) DEFAULT NULL,
            `contact_person` varchar(150) DEFAULT NULL,
            `phone` varchar(50) DEFAULT NULL,
            `email` varchar(150) DEFAULT NULL,
            `address` text DEFAULT NULL,
            `status` tinyint(1) NOT NULL DEFAULT 1,
            `date_created` timestamp NOT NULL DEFAULT current_timestamp(),
            `date_updated` datetime DEFAULT NULL ON UPDATE current_timestamp(),
            PRIMARY KEY (`supplier_id`),
            UNIQUE KEY `uniq_supplier_code` (`supplier_code`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

        $this->db->query("CREATE TABLE IF NOT EXISTS `purchase_orders` (
            `purchase_order_id` int(30) NOT NULL AUTO_INCREMENT,
            `po_number` varchar(50) NOT NULL,
            `supplier_id` int(30) NOT NULL,
            `store_id` int(30) DEFAULT NULL,
            `order_date` date NOT NULL,
            `expected_date` date DEFAULT NULL,
            `status` varchar(30) NOT NULL DEFAULT 'draft',
            `total_amount` double NOT NULL DEFAULT 0,
            `notes` text DEFAULT NULL,
            `created_by` int(30) DEFAULT NULL,
            `date_created` timestamp NOT NULL DEFAULT current_timestamp(),
            PRIMARY KEY (`purchase_order_id`),
            UNIQUE KEY `uniq_po_number` (`po_number`),
            KEY `idx_po_supplier_id` (`supplier_id`),
            KEY `idx_po_store_id` (`store_id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

        $this->db->query("CREATE TABLE IF NOT EXISTS `purchase_order_items` (
            `purchase_item_id` int(30) NOT NULL AUTO_INCREMENT,
            `purchase_order_id` int(30) NOT NULL,
            `product_id` int(30) NOT NULL,
            `quantity` double NOT NULL DEFAULT 0,
            `unit_cost` double NOT NULL DEFAULT 0,
            `line_total` double NOT NULL DEFAULT 0,
            PRIMARY KEY (`purchase_item_id`),
            KEY `idx_purchase_order_id` (`purchase_order_id`),
            KEY `idx_purchase_product_id` (`product_id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

        if(!in_array('store_id', $stock_columns)){
            $this->db->query("ALTER TABLE `stock_list` ADD COLUMN `store_id` int(30) DEFAULT NULL AFTER `product_id`");
        }
        if(!in_array('supplier_id', $stock_columns)){
            $this->db->query("ALTER TABLE `stock_list` ADD COLUMN `supplier_id` int(30) DEFAULT NULL AFTER `store_id`");
        }

        if(!in_array('customer_id', $transaction_columns)){
            $this->db->query("ALTER TABLE `transaction_list` ADD COLUMN `customer_id` int(30) DEFAULT NULL AFTER `change`");
        }
        if(!in_array('store_id', $transaction_columns)){
            $this->db->query("ALTER TABLE `transaction_list` ADD COLUMN `store_id` int(30) DEFAULT NULL AFTER `customer_id`");
        }
        if(!in_array('subtotal', $transaction_columns)){
            $this->db->query("ALTER TABLE `transaction_list` ADD COLUMN `subtotal` double NOT NULL DEFAULT 0 AFTER `receipt_no`");
        }
        if(!in_array('discount_amount', $transaction_columns)){
            $this->db->query("ALTER TABLE `transaction_list` ADD COLUMN `discount_amount` double NOT NULL DEFAULT 0 AFTER `total`");
        }
        if(!in_array('points_earned', $transaction_columns)){
            $this->db->query("ALTER TABLE `transaction_list` ADD COLUMN `points_earned` double NOT NULL DEFAULT 0 AFTER `discount_amount`");
        }
        if(!in_array('points_redeemed', $transaction_columns)){
            $this->db->query("ALTER TABLE `transaction_list` ADD COLUMN `points_redeemed` double NOT NULL DEFAULT 0 AFTER `points_earned`");
        }

        $transaction_customer_index = $this->db->query("SHOW INDEX FROM `transaction_list` WHERE Key_name = 'idx_transaction_customer_id'");
        if(!$transaction_customer_index || $transaction_customer_index->num_rows <= 0){
            $this->db->query("ALTER TABLE `transaction_list` ADD INDEX `idx_transaction_customer_id` (`customer_id`)");
        }
        $transaction_store_index = $this->db->query("SHOW INDEX FROM `transaction_list` WHERE Key_name = 'idx_transaction_store_id'");
        if(!$transaction_store_index || $transaction_store_index->num_rows <= 0){
            $this->db->query("ALTER TABLE `transaction_list` ADD INDEX `idx_transaction_store_id` (`store_id`)");
        }
        $transaction_user_index = $this->db->query("SHOW INDEX FROM `transaction_list` WHERE Key_name = 'idx_transaction_user_id'");
        if(!$transaction_user_index || $transaction_user_index->num_rows <= 0){
            $this->db->query("ALTER TABLE `transaction_list` ADD INDEX `idx_transaction_user_id` (`user_id`)");
        }
        $transaction_items_product_index = $this->db->query("SHOW INDEX FROM `transaction_items` WHERE Key_name = 'idx_transaction_item_product_id'");
        if(!$transaction_items_product_index || $transaction_items_product_index->num_rows <= 0){
            $this->db->query("ALTER TABLE `transaction_items` ADD INDEX `idx_transaction_item_product_id` (`product_id`)");
        }

        $settings_defaults = array(
            'shop_name' => 'Shop Management System',
            'receipt_footer' => 'Thank you',
            'receipt_footer_urdu' => 'شکریہ',
            'enable_urdu_font' => '0',
            'default_printer_type' => 'browser',
            'thermal_paper_width' => '80',
            'allow_urdu_ui_toggle' => '1',
            'loyalty_points_rate' => '1',
            'loyalty_point_value' => '1',
            'default_store_id' => '1'
        );
        foreach($settings_defaults as $key => $value){
            $stmt = $this->db->prepare("INSERT INTO `system_settings` (`meta_key`, `meta_value`) VALUES (?, ?) ON DUPLICATE KEY UPDATE `meta_value` = COALESCE(`meta_value`, VALUES(`meta_value`))");
            if($stmt){
                $stmt->bind_param('ss', $key, $value);
                $stmt->execute();
                $stmt->close();
            }
        }

        $role_index_exists = false;
        $user_index_query = $this->db->query("SHOW INDEX FROM `user_list` WHERE Key_name = 'idx_user_role_id'");
        if($user_index_query && $user_index_query->num_rows > 0){
            $role_index_exists = true;
        }
        if(!$role_index_exists){
            $this->db->query("ALTER TABLE `user_list` ADD INDEX `idx_user_role_id` (`role_id`)");
        }

        $constraint_exists = false;
        $constraint_query = $this->db->query("SELECT CONSTRAINT_NAME FROM information_schema.KEY_COLUMN_USAGE WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'user_list' AND COLUMN_NAME = 'role_id' AND REFERENCED_TABLE_NAME = 'roles' LIMIT 1");
        if($constraint_query && $constraint_query->num_rows > 0){
            $constraint_exists = true;
        }
        if(!$constraint_exists){
            $this->db->query("ALTER TABLE `user_list` ADD CONSTRAINT `fk_user_role_id` FOREIGN KEY (`role_id`) REFERENCES `roles`(`role_id`) ON DELETE SET NULL");
        }

        $default_roles = $this->get_default_roles();
        foreach($default_roles as $role){
            $stmt = $this->db->prepare("INSERT INTO `roles` (`name`,`slug`,`description`,`permissions`,`status`) VALUES (?,?,?,?,1) ON DUPLICATE KEY UPDATE `name` = VALUES(`name`), `description` = VALUES(`description`), `permissions` = VALUES(`permissions`), `status` = VALUES(`status`)");
            if($stmt){
                $permissions = json_encode($role['permissions']);
                $stmt->bind_param('ssss', $role['name'], $role['slug'], $role['description'], $permissions);
                $stmt->execute();
                $stmt->close();
            }
        }

        $admin_role_id = $this->get_role_id_by_slug('admin');
        $manager_role_id = $this->get_role_id_by_slug('manager');
        $user_role_id = $this->get_role_id_by_slug('user');

        if($admin_role_id){
            $this->db->query("UPDATE `user_list` SET `role_id` = {$admin_role_id} WHERE `role_id` IS NULL AND `type` = 1");
        }
        if($user_role_id){
            $this->db->query("UPDATE `user_list` SET `role_id` = {$user_role_id} WHERE `role_id` IS NULL AND `type` = 0");
            $this->db->query("UPDATE `user_list` SET `role_id` = {$user_role_id} WHERE `role_id` IS NULL");
        }
        if($manager_role_id){
            $this->db->query("UPDATE `roles` SET `status` = 1 WHERE `role_id` = {$manager_role_id}");
        }

        $default_store_stmt = $this->db->prepare("INSERT INTO `stores` (`store_code`,`name`,`phone`,`email`,`address`,`manager_name`,`status`) VALUES ('MAIN','Main Store',NULL,NULL,'Head Office',NULL,1) ON DUPLICATE KEY UPDATE `name` = `name`");
        if($default_store_stmt){
            $default_store_stmt->execute();
            $default_store_stmt->close();
        }

        $default_store_result = $this->db->query("SELECT `store_id` FROM `stores` WHERE `store_code` = 'MAIN' LIMIT 1");
        $default_store_id = ($default_store_result && $default_store_result->num_rows > 0) ? (int) $default_store_result->fetch_assoc()['store_id'] : 1;
        $this->save_setting('default_store_id', (string) $default_store_id);
        $this->db->query("UPDATE `stock_list` SET `store_id` = {$default_store_id} WHERE `store_id` IS NULL");
        $this->db->query("UPDATE `transaction_list` SET `store_id` = {$default_store_id} WHERE `store_id` IS NULL");
        $this->db->query("INSERT INTO `store_inventory` (`store_id`,`product_id`,`quantity`,`reorder_level`,`suggested_reorder_qty`)
            SELECT {$default_store_id}, p.product_id,
                GREATEST(COALESCE(stock_totals.total_stock,0) - COALESCE(sold_totals.total_sold,0),0) as quantity,
                p.alert_restock,
                GREATEST(p.alert_restock - GREATEST(COALESCE(stock_totals.total_stock,0) - COALESCE(sold_totals.total_sold,0),0),0) as suggested_reorder_qty
            FROM `product_list` p
            LEFT JOIN (
                SELECT `store_id`,`product_id`, SUM(`quantity`) as total_stock
                FROM `stock_list`
                GROUP BY `store_id`,`product_id`
            ) stock_totals ON stock_totals.product_id = p.product_id AND stock_totals.store_id = {$default_store_id}
            LEFT JOIN (
                SELECT tl.store_id, ti.product_id, SUM(ti.quantity) as total_sold
                FROM `transaction_items` ti
                INNER JOIN `transaction_list` tl ON tl.transaction_id = ti.transaction_id
                GROUP BY tl.store_id, ti.product_id
            ) sold_totals ON sold_totals.product_id = p.product_id AND sold_totals.store_id = {$default_store_id}
            ON DUPLICATE KEY UPDATE
                `quantity` = VALUES(`quantity`),
                `reorder_level` = VALUES(`reorder_level`),
                `suggested_reorder_qty` = VALUES(`suggested_reorder_qty`)");
    }
    protected function get_default_roles(){
        return array(
            array(
                'name' => 'Admin',
                'slug' => 'admin',
                'description' => 'Full access across the system.',
                'permissions' => array('*')
            ),
            array(
                'name' => 'Manager',
                'slug' => 'manager',
                'description' => 'Operational access without user or maintenance control.',
                'permissions' => array(
                    'dashboard.view',
                    'products.view',
                    'products.manage',
                    'stocks.view',
                    'stocks.manage',
                    'customers.view',
                    'customers.manage',
                    'stores.view',
                    'stores.manage',
                    'suppliers.view',
                    'suppliers.manage',
                    'staff.view',
                    'staff.manage',
                    'sales.view',
                    'sales.manage',
                    'reports.view',
                    'reports.analytics',
                    'settings.manage'
                )
            ),
            array(
                'name' => 'Staff/User',
                'slug' => 'user',
                'description' => 'Basic shop operations only.',
                'permissions' => array(
                    'dashboard.view',
                    'customers.view',
                    'sales.view',
                    'sales.manage',
                    'stores.view',
                    'suppliers.view',
                    'reports.view_own'
                )
            )
        );
    }
    protected function save_setting($key, $value){
        $stmt = $this->db->prepare("INSERT INTO `system_settings` (`meta_key`, `meta_value`) VALUES (?, ?) ON DUPLICATE KEY UPDATE `meta_value` = VALUES(`meta_value`)");
        if($stmt){
            $stmt->bind_param('ss', $key, $value);
            $stmt->execute();
            $stmt->close();
        }
    }
    protected function get_role_id_by_slug($slug){
        $stmt = $this->db->prepare("SELECT `role_id` FROM `roles` WHERE `slug` = ? LIMIT 1");
        if(!$stmt){
            return null;
        }
        $stmt->bind_param('s', $slug);
        $stmt->execute();
        $result = $stmt->get_result();
        $row = $result ? $result->fetch_assoc() : null;
        $stmt->close();
        return $row ? (int) $row['role_id'] : null;
    }
    function __destruct(){
         $this->db->close();
    }
}

function format_num($number = '',$decimal=''){
    if(is_numeric($number)){
        $ex = explode(".",$number);
        $dec_len = isset($ex[1]) ? strlen($ex[1]) : 0;
        if(!empty($decimal) || is_numeric($decimal)){
            return number_format($number,$decimal);
        }else{
            return number_format($number,$dec_len);
        }
    }else{
        return 'Invalid input.';
    }
}

$db = new DBConnection();
$conn = $db->db_connect();
