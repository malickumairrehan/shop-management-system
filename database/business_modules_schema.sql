-- Business Modules Schema Additions for Shop Management System
-- Generated for modular customer, staff, store, supplier, and reporting features.

ALTER TABLE `product_list`
    ADD COLUMN `cost` double NOT NULL DEFAULT 0 AFTER `price`;

ALTER TABLE `stock_list`
    ADD COLUMN `store_id` int(30) DEFAULT NULL AFTER `product_id`,
    ADD COLUMN `supplier_id` int(30) DEFAULT NULL AFTER `store_id`;

ALTER TABLE `transaction_list`
    ADD COLUMN `customer_id` int(30) DEFAULT NULL AFTER `change`,
    ADD COLUMN `store_id` int(30) DEFAULT NULL AFTER `customer_id`,
    ADD COLUMN `subtotal` double NOT NULL DEFAULT 0 AFTER `receipt_no`,
    ADD COLUMN `discount_amount` double NOT NULL DEFAULT 0 AFTER `total`,
    ADD COLUMN `points_earned` double NOT NULL DEFAULT 0 AFTER `discount_amount`,
    ADD COLUMN `points_redeemed` double NOT NULL DEFAULT 0 AFTER `points_earned`,
    ADD INDEX `idx_transaction_customer_id` (`customer_id`),
    ADD INDEX `idx_transaction_store_id` (`store_id`),
    ADD INDEX `idx_transaction_user_id` (`user_id`);

ALTER TABLE `transaction_items`
    ADD INDEX `idx_transaction_item_product_id` (`product_id`);

CREATE TABLE `customers` (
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE `loyalty_points` (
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE `stores` (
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE `store_inventory` (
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE `stock_transfers` (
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE `staff_profiles` (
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE `staff_shifts` (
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE `attendance_logs` (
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE `performance_metrics` (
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE `suppliers` (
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE `purchase_orders` (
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE `purchase_order_items` (
    `purchase_item_id` int(30) NOT NULL AUTO_INCREMENT,
    `purchase_order_id` int(30) NOT NULL,
    `product_id` int(30) NOT NULL,
    `quantity` double NOT NULL DEFAULT 0,
    `unit_cost` double NOT NULL DEFAULT 0,
    `line_total` double NOT NULL DEFAULT 0,
    PRIMARY KEY (`purchase_item_id`),
    KEY `idx_purchase_order_id` (`purchase_order_id`),
    KEY `idx_purchase_product_id` (`product_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
