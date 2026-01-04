<?php
$servername = "localhost";
$username = "root";  
$password = "";      
$dbname = "zuriishop"; 

$conn = new mysqli($servername, $username, $password, $dbname);

if ($conn->connect_error) {
    die("Kết nối thất bại: " . $conn->connect_error);
}

$conn->set_charset("utf8mb4");


function initDatabaseTables($conn) {
    try {
        $conn->query("SET FOREIGN_KEY_CHECKS = 0");
        
        $reviews_table = "CREATE TABLE IF NOT EXISTS `reviews` (
            `id` int UNSIGNED NOT NULL AUTO_INCREMENT,
            `user_id` int UNSIGNED NOT NULL,
            `order_id` int NOT NULL,
            `rating` tinyint UNSIGNED NOT NULL,
            `content` text NOT NULL,
            `images` json DEFAULT NULL,
            `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`),
            KEY `user_id` (`user_id`),
            KEY `order_id` (`order_id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci";
        $conn->query($reviews_table);
        
        $account_transactions_table = "CREATE TABLE IF NOT EXISTS `account_transactions` (
            `id` int UNSIGNED NOT NULL AUTO_INCREMENT,
            `user_id` int UNSIGNED NOT NULL,
            `type` enum('credit','debit') NOT NULL,
            `amount` decimal(12,2) NOT NULL,
            `balance_after` decimal(12,2) NOT NULL,
            `note` varchar(255) DEFAULT NULL,
            `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`),
            KEY `user_id` (`user_id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci";
        $conn->query($account_transactions_table);
        
        $orders_table = "CREATE TABLE IF NOT EXISTS `orders` (
            `id` int NOT NULL AUTO_INCREMENT,
            `user_id` int UNSIGNED NOT NULL,
            `confirmed_by` int UNSIGNED DEFAULT NULL,
            `product_id` int UNSIGNED DEFAULT NULL,
            `product_name` varchar(200) DEFAULT NULL,
            `total` decimal(10,2) DEFAULT '0.00',
            `pay_now` decimal(10,2) DEFAULT '0.00',
            `gtd` decimal(10,2) DEFAULT '0.00',
            `deposit` decimal(10,2) DEFAULT '0.00',
            `refunded` tinyint(1) DEFAULT '0',
            `status` enum('pending','confirmed','shipped','completed','cancelled') DEFAULT 'pending',
            `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`),
            KEY `user_id` (`user_id`),
            KEY `idx_confirmed_by` (`confirmed_by`),
            KEY `idx_product_id` (`product_id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci";
        $conn->query($orders_table);
        
        $check_product_id = $conn->query("SHOW COLUMNS FROM `orders` LIKE 'product_id'");
        if ($check_product_id && $check_product_id->num_rows == 0) {
            $conn->query("ALTER TABLE `orders` ADD COLUMN `product_id` int UNSIGNED DEFAULT NULL AFTER `confirmed_by`");
            $conn->query("ALTER TABLE `orders` ADD COLUMN `product_name` varchar(200) DEFAULT NULL AFTER `product_id`");
            $conn->query("ALTER TABLE `orders` ADD KEY `idx_product_id` (`product_id`)");
        }
        if ($check_product_id) $check_product_id->free();
        
        $check_pay_now = $conn->query("SHOW COLUMNS FROM `orders` LIKE 'pay_now'");
        if ($check_pay_now && $check_pay_now->num_rows == 0) {
            $conn->query("ALTER TABLE `orders` ADD COLUMN `pay_now` decimal(10,2) DEFAULT '0.00' AFTER `total`");
        }
        if ($check_pay_now) $check_pay_now->free();
        
        $check_gtd = $conn->query("SHOW COLUMNS FROM `orders` LIKE 'gtd'");
        if ($check_gtd && $check_gtd->num_rows == 0) {
            $conn->query("ALTER TABLE `orders` ADD COLUMN `gtd` decimal(10,2) DEFAULT '0.00' AFTER `pay_now`");
        }
        if ($check_gtd) $check_gtd->free();
        
        $check_deposit = $conn->query("SHOW COLUMNS FROM `orders` LIKE 'deposit'");
        if ($check_deposit && $check_deposit->num_rows == 0) {
            $conn->query("ALTER TABLE `orders` ADD COLUMN `deposit` decimal(10,2) DEFAULT '0.00' AFTER `gtd`");
        }
        if ($check_deposit) $check_deposit->free();
        
        $check_refunded = $conn->query("SHOW COLUMNS FROM `orders` LIKE 'refunded'");
        if ($check_refunded && $check_refunded->num_rows == 0) {
            $conn->query("ALTER TABLE `orders` ADD COLUMN `refunded` tinyint(1) DEFAULT '0' AFTER `deposit`");
        }
        if ($check_refunded) $check_refunded->free();
        
        $check_address = $conn->query("SHOW COLUMNS FROM `orders` LIKE 'address'");
        if ($check_address && $check_address->num_rows == 0) {
            $conn->query("ALTER TABLE `orders` ADD COLUMN `address` varchar(255) DEFAULT NULL AFTER `fullname`");
        }
        if ($check_address) $check_address->free();
        
        $check_pickup_date = $conn->query("SHOW COLUMNS FROM `orders` LIKE 'pickup_date'");
        if ($check_pickup_date && $check_pickup_date->num_rows == 0) {
            $conn->query("ALTER TABLE `orders` ADD COLUMN `pickup_date` date DEFAULT NULL AFTER `address`");
        }
        if ($check_pickup_date) $check_pickup_date->free();
        
        $check_return_date = $conn->query("SHOW COLUMNS FROM `orders` LIKE 'return_date'");
        if ($check_return_date && $check_return_date->num_rows == 0) {
            $conn->query("ALTER TABLE `orders` ADD COLUMN `return_date` date DEFAULT NULL AFTER `pickup_date`");
        }
        if ($check_return_date) $check_return_date->free();
        
        $check_pickup_time = $conn->query("SHOW COLUMNS FROM `orders` LIKE 'pickup_time'");
        if ($check_pickup_time && $check_pickup_time->num_rows == 0) {
            $conn->query("ALTER TABLE `orders` ADD COLUMN `pickup_time` varchar(50) DEFAULT NULL AFTER `return_date`");
        }
        if ($check_pickup_time) $check_pickup_time->free();
        
        $check_pickup_method = $conn->query("SHOW COLUMNS FROM `orders` LIKE 'pickup_method'");
        if ($check_pickup_method && $check_pickup_method->num_rows == 0) {
            $conn->query("ALTER TABLE `orders` ADD COLUMN `pickup_method` varchar(100) DEFAULT NULL AFTER `pickup_time`");
        }
        if ($check_pickup_method) $check_pickup_method->free();
        
        $check_rental_type = $conn->query("SHOW COLUMNS FROM `orders` LIKE 'rental_type'");
        if ($check_rental_type && $check_rental_type->num_rows == 0) {
            $conn->query("ALTER TABLE `orders` ADD COLUMN `rental_type` varchar(50) DEFAULT NULL AFTER `pickup_method`");
        }
        if ($check_rental_type) $check_rental_type->free();
        
        $check_payment_method = $conn->query("SHOW COLUMNS FROM `orders` LIKE 'payment_method'");
        if ($check_payment_method && $check_payment_method->num_rows == 0) {
            $conn->query("ALTER TABLE `orders` ADD COLUMN `payment_method` varchar(50) DEFAULT NULL AFTER `rental_type`");
        }
        if ($check_payment_method) $check_payment_method->free();
        
        $check_rental_fee = $conn->query("SHOW COLUMNS FROM `orders` LIKE 'rental_fee'");
        if ($check_rental_fee && $check_rental_fee->num_rows == 0) {
            $conn->query("ALTER TABLE `orders` ADD COLUMN `rental_fee` decimal(10,2) DEFAULT '0.00' AFTER `deposit`");
        }
        if ($check_rental_fee) $check_rental_fee->free();
        
        $check_total_amount = $conn->query("SHOW COLUMNS FROM `orders` LIKE 'total_amount'");
        if ($check_total_amount && $check_total_amount->num_rows == 0) {
            $conn->query("ALTER TABLE `orders` ADD COLUMN `total_amount` decimal(10,2) DEFAULT '0.00' AFTER `rental_fee`");
        }
        if ($check_total_amount) $check_total_amount->free();
        
        $check_refund_amount = $conn->query("SHOW COLUMNS FROM `orders` LIKE 'refund_amount'");
        if ($check_refund_amount && $check_refund_amount->num_rows == 0) {
            $conn->query("ALTER TABLE `orders` ADD COLUMN `refund_amount` decimal(10,2) DEFAULT '0.00' AFTER `total_amount`");
        }
        if ($check_refund_amount) $check_refund_amount->free();
        
        $check_current_payment = $conn->query("SHOW COLUMNS FROM `orders` LIKE 'current_payment'");
        if ($check_current_payment && $check_current_payment->num_rows == 0) {
            $conn->query("ALTER TABLE `orders` ADD COLUMN `current_payment` decimal(10,2) DEFAULT '0.00' AFTER `refund_amount`");
        }
        if ($check_current_payment) $check_current_payment->free();
        
        $users_table = "CREATE TABLE IF NOT EXISTS `users` (
            `id` int UNSIGNED NOT NULL AUTO_INCREMENT,
            `fullname` varchar(100) NOT NULL,
            `email` varchar(100) NOT NULL,
            `role` enum('khach','nhanvien','admin') NOT NULL DEFAULT 'khach',
            `phone` varchar(20) DEFAULT NULL,
            `balance` decimal(12,2) DEFAULT '0.00',
            `avatar` varchar(255) DEFAULT 'uploads/default-avatar.png',
            `city` varchar(100) DEFAULT NULL,
            `district` varchar(100) DEFAULT NULL,
            `ward` varchar(100) DEFAULT NULL,
            `password` varchar(255) NOT NULL,
            `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
            `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`),
            UNIQUE KEY `email` (`email`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci";
        $conn->query($users_table);
        
        $check_balance = $conn->query("SHOW COLUMNS FROM `users` LIKE 'balance'");
        if ($check_balance && $check_balance->num_rows == 0) {
            $conn->query("ALTER TABLE `users` ADD COLUMN `balance` decimal(12,2) DEFAULT '0.00' AFTER `phone`");
        }
        if ($check_balance) $check_balance->free();
        
        $conn->query("SET FOREIGN_KEY_CHECKS = 1");
        
        try {
            $conn->query("ALTER TABLE `reviews` 
                ADD CONSTRAINT `fk_reviews_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
                ADD CONSTRAINT `fk_reviews_order` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE");
        } catch (mysqli_sql_exception $e) {
        }
        
        try {
            $conn->query("ALTER TABLE `account_transactions` 
                ADD CONSTRAINT `fk_at_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE");
        } catch (mysqli_sql_exception $e) {
        }
        
        try {
            $conn->query("ALTER TABLE `orders` 
                ADD CONSTRAINT `fk_orders_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE");
        } catch (mysqli_sql_exception $e) {
        }
        
        $messages_table = "CREATE TABLE IF NOT EXISTS `messages` (
            `id` int UNSIGNED NOT NULL AUTO_INCREMENT,
            `from_user_id` int UNSIGNED NOT NULL,
            `to_user_id` int UNSIGNED NOT NULL,
            `message` text NOT NULL,
            `is_read` tinyint(1) DEFAULT '0',
            `product_id` int UNSIGNED DEFAULT NULL,
            `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`),
            KEY `from_user_id` (`from_user_id`),
            KEY `to_user_id` (`to_user_id`),
            KEY `is_read` (`is_read`),
            KEY `created_at` (`created_at`),
            KEY `product_id` (`product_id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci";
        $conn->query($messages_table);
        
        $check_column = $conn->query("SHOW COLUMNS FROM `messages` LIKE 'product_id'");
        if ($check_column->num_rows == 0) {
            $conn->query("ALTER TABLE `messages` ADD COLUMN `product_id` int UNSIGNED DEFAULT NULL AFTER `is_read`, ADD KEY `product_id` (`product_id`)");
        }
        
        $activity_log_table = "CREATE TABLE IF NOT EXISTS `activity_log` (
            `id` int UNSIGNED NOT NULL AUTO_INCREMENT,
            `user_id` int UNSIGNED NOT NULL,
            `action_type` varchar(50) NOT NULL,
            `action_description` text NOT NULL,
            `related_id` int UNSIGNED DEFAULT NULL,
            `related_type` varchar(50) DEFAULT NULL,
            `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`),
            KEY `user_id` (`user_id`),
            KEY `action_type` (`action_type`),
            KEY `created_at` (`created_at`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci";
        $conn->query($activity_log_table);
        
        $work_sessions_table = "CREATE TABLE IF NOT EXISTS `work_sessions` (
            `id` int UNSIGNED NOT NULL AUTO_INCREMENT,
            `user_id` int UNSIGNED NOT NULL,
            `start_time` datetime NOT NULL,
            `end_time` datetime DEFAULT NULL,
            `duration_seconds` int UNSIGNED DEFAULT NULL,
            `date` date DEFAULT NULL,
            `note` text DEFAULT NULL,
            `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`),
            KEY `user_id` (`user_id`),
            KEY `date` (`date`),
            KEY `start_time` (`start_time`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci";
        $conn->query($work_sessions_table);
        
    } catch (Exception $e) {
    }
}


function logActivity($conn, $user_id, $action_type, $action_description, $related_id = null, $related_type = null) {
    try {
        $sql = "INSERT INTO activity_log (user_id, action_type, action_description, related_id, related_type, created_at) 
                VALUES (?, ?, ?, ?, ?, NOW())";
        $stmt = $conn->prepare($sql);
        if ($stmt) {
            $stmt->bind_param('issis', $user_id, $action_type, $action_description, $related_id, $related_type);
            $stmt->execute();
            $stmt->close();
        }
    } catch (Exception $e) {
    }
}

initDatabaseTables($conn);
?>
