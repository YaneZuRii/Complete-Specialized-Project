-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Máy chủ: 127.0.0.1:3306
-- Thời gian đã tạo: Th12 24, 2025 lúc 03:17 AM
-- Phiên bản máy phục vụ: 9.1.0
-- Phiên bản PHP: 8.3.14

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Cơ sở dữ liệu: `zuriishop`
--

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `account_transactions`
--

DROP TABLE IF EXISTS `account_transactions`;
CREATE TABLE IF NOT EXISTS `account_transactions` (
  `id` int UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` int UNSIGNED NOT NULL,
  `type` enum('credit','debit') NOT NULL,
  `amount` decimal(12,2) NOT NULL,
  `balance_after` decimal(12,2) NOT NULL,
  `note` varchar(255) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `user_id` (`user_id`)
) ENGINE=InnoDB AUTO_INCREMENT=41 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Đang đổ dữ liệu cho bảng `account_transactions`
--

INSERT INTO `account_transactions` (`id`, `user_id`, `type`, `amount`, `balance_after`, `note`, `created_at`) VALUES
(1, 20, 'debit', 980000.00, 8740000.00, 'Thanh toán đơn hàng - Sandrone', '2025-12-12 05:36:59'),
(2, 20, 'credit', 700000.00, 9440000.00, 'Hoàn tiền đơn hàng #7 (GTD + cọc slot)', '2025-12-12 05:37:30'),
(3, 20, 'debit', 980000.00, 8460000.00, 'Thanh toán đơn hàng - Sandrone', '2025-12-13 11:46:59'),
(4, 20, 'credit', 980000.00, 9440000.00, 'Hoàn tiền đơn hàng #8 (Hủy đơn hàng)', '2025-12-13 11:47:25'),
(5, 20, 'debit', 1300000.00, 8140000.00, 'Thanh toán đơn hàng - Gwen ver tết', '2025-12-13 11:50:46'),
(6, 20, 'debit', 100000.00, 8040000.00, 'Thanh toán đơn hàng - Sandrone', '2025-12-13 14:40:32'),
(7, 23, 'debit', 980000.00, 1020000.00, 'Thanh toán đơn hàng - Sandrone', '2025-12-13 14:47:25'),
(8, 20, 'debit', 860000.00, 7180000.00, 'Thanh toán đơn hàng - Sandrone', '2025-12-13 14:56:33'),
(9, 20, 'credit', 700000.00, 7880000.00, 'Hoàn tiền đơn hàng #12 (GTD + cọc slot)', '2025-12-13 14:57:54'),
(10, 23, 'credit', 980000.00, 2000000.00, 'Hoàn tiền đơn hàng #11 (Hủy đơn hàng)', '2025-12-14 05:14:07'),
(11, 20, 'credit', 800000.00, 8680000.00, 'Hoàn tiền đơn hàng #9 (GTD + cọc slot)', '2025-12-14 07:21:20'),
(12, 20, 'credit', 700000.00, 9380000.00, 'Hoàn tiền đơn hàng #10 (GTD + cọc slot)', '2025-12-14 07:21:37'),
(13, 20, 'debit', 100000.00, 9280000.00, 'Thanh toán đơn hàng - Ahri', '2025-12-14 07:43:33'),
(14, 20, 'debit', 770000.00, 8510000.00, 'Thanh toán số tiền còn lại - Đơn hàng #13', '2025-12-14 07:45:59'),
(15, 20, 'credit', 500000.00, 9010000.00, 'Hoàn tiền đơn hàng #13 (Hủy đơn - đã xác nhận, chỉ hoàn GTD)', '2025-12-14 08:03:00'),
(16, 20, 'debit', 1900000.00, 7110000.00, 'Thanh toán đơn hàng - The Herta', '2025-12-14 08:05:10'),
(17, 20, 'credit', 1800000.00, 8910000.00, 'Hoàn tiền đơn hàng #14 (Hủy đơn - đã xác nhận, hoàn GTD + tiền thuê)', '2025-12-14 08:06:17'),
(18, 20, 'debit', 1218500.00, 7691500.00, 'Thanh toán đơn hàng - Citlali', '2025-12-15 03:35:50'),
(19, 20, 'credit', 800000.00, 8491500.00, 'Hoàn tiền đơn hàng #15 (GTD + cọc slot)', '2025-12-15 03:36:41'),
(20, 20, 'debit', 980000.00, 7511500.00, 'Thanh toán đơn hàng - Sandrone', '2025-12-16 22:36:56'),
(21, 20, 'credit', 700000.00, 8211500.00, 'Hoàn tiền đơn hàng #16 (GTD + cọc slot)', '2025-12-16 22:37:36'),
(22, 20, 'debit', 1042500.00, 7169000.00, 'Thanh toán đơn hàng - Durin', '2025-12-17 00:12:32'),
(23, 20, 'credit', 942500.00, 8111500.00, 'Hoàn tiền đơn hàng #17 (Hủy đơn - đã xác nhận, hoàn GTD + tiền thuê)', '2025-12-17 00:14:31'),
(24, 20, 'debit', 850000.00, 7261500.00, 'Thanh toán đơn hàng - Alice', '2025-12-17 00:14:59'),
(25, 20, 'credit', 750000.00, 8011500.00, 'Hoàn tiền đơn hàng #18 (Hủy đơn - đã xác nhận, hoàn GTD + tiền thuê)', '2025-12-17 02:39:13'),
(26, 20, 'debit', 1000000.00, 7011500.00, 'Thanh toán đơn hàng - Alice', '2025-12-17 04:18:19'),
(27, 20, 'credit', 700000.00, 7711500.00, 'Hoàn tiền đơn hàng #19 (GTD + cọc slot)', '2025-12-17 04:22:34'),
(28, 20, 'debit', 1740000.00, 8260000.00, 'Thanh toán đơn thuê #20 - The Herta', '2025-12-21 16:51:17'),
(29, 20, 'credit', 1640000.00, 9900000.00, 'Hoàn tiền đơn hàng #20 (Hủy đơn: GTD + tiền thuê, trừ cọc 100.000đ)', '2025-12-21 17:05:16'),
(30, 20, 'debit', 1042500.00, 8857500.00, 'Thanh toán đơn thuê #21 - Durin', '2025-12-21 17:06:10'),
(31, 25, 'debit', 1042500.00, 8957500.00, 'Thanh toán đơn thuê #22 - Durin', '2025-12-21 17:16:24'),
(32, 25, 'credit', 942500.00, 9900000.00, 'Hoàn tiền đơn hàng #22 (Hủy đơn: GTD + tiền thuê, trừ cọc 100.000đ)', '2025-12-21 17:18:15'),
(33, 20, 'credit', 900000.00, 9757500.00, 'Hoàn tiền đơn hàng #21 (GTD + cọc slot)', '2025-12-21 17:26:18'),
(34, 20, 'debit', 0.00, 9757500.00, 'Thanh toán đơn thuê mới #22 - Durin', '2025-12-21 17:26:18'),
(35, 20, 'debit', 1540000.00, 8217500.00, 'Thanh toán đơn thuê #23 - Columbina', '2025-12-22 06:43:52'),
(36, 20, 'credit', 1440000.00, 9657500.00, 'Hoàn tiền đơn hàng #23 (Hủy đơn: GTD + tiền thuê, trừ cọc 100.000đ)', '2025-12-22 06:45:01'),
(37, 20, 'debit', 940000.00, 8717500.00, 'Thanh toán đơn thuê #24 - Yae Miko', '2025-12-24 01:04:24'),
(38, 20, 'credit', 700000.00, 9417500.00, 'Hoàn tiền đơn hàng #24 (GTD + cọc slot)', '2025-12-24 01:06:34'),
(39, 20, 'debit', 0.00, 9417500.00, 'Thanh toán đơn thuê mới #25 - Yae Miko', '2025-12-24 01:06:34'),
(40, 20, 'debit', 850000.00, 8567500.00, 'Thanh toán đơn thuê #25 - Jett', '2025-12-24 01:55:39');

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `activity_log`
--

DROP TABLE IF EXISTS `activity_log`;
CREATE TABLE IF NOT EXISTS `activity_log` (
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
) ENGINE=InnoDB AUTO_INCREMENT=352 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Đang đổ dữ liệu cho bảng `activity_log`
--

INSERT INTO `activity_log` (`id`, `user_id`, `action_type`, `action_description`, `related_id`, `related_type`, `created_at`) VALUES
(1, 19, 'logout', 'Đăng xuất khỏi hệ thống', NULL, NULL, '2025-12-12 06:33:36'),
(2, 19, 'login', 'Đăng nhập vào hệ thống', NULL, NULL, '2025-12-12 06:33:43'),
(3, 19, 'create_product', 'Thêm sản phẩm: fg', 34, 'product', '2025-12-12 06:34:05'),
(4, 19, 'delete_product', 'Xóa sản phẩm: fg', 34, 'product', '2025-12-12 06:34:12'),
(5, 19, 'logout', 'Đăng xuất khỏi hệ thống', NULL, NULL, '2025-12-12 06:48:02'),
(6, 20, 'login', 'Đăng nhập vào hệ thống', NULL, NULL, '2025-12-12 06:48:09'),
(7, 19, 'login', 'Đăng nhập vào hệ thống', NULL, NULL, '2025-12-13 10:50:31'),
(8, 19, 'logout', 'Đăng xuất khỏi hệ thống', NULL, NULL, '2025-12-13 10:51:48'),
(9, 20, 'login', 'Đăng nhập vào hệ thống', NULL, NULL, '2025-12-13 10:52:03'),
(10, 20, 'logout', 'Đăng xuất khỏi hệ thống', NULL, NULL, '2025-12-13 10:52:36'),
(11, 19, 'login', 'Đăng nhập vào hệ thống', NULL, NULL, '2025-12-13 10:52:45'),
(12, 19, 'logout', 'Đăng xuất khỏi hệ thống', NULL, NULL, '2025-12-13 10:58:43'),
(13, 20, 'login', 'Đăng nhập vào hệ thống', NULL, NULL, '2025-12-13 10:59:05'),
(14, 20, 'logout', 'Đăng xuất khỏi hệ thống', NULL, NULL, '2025-12-13 11:06:02'),
(15, 20, 'login', 'Đăng nhập vào hệ thống', NULL, NULL, '2025-12-13 11:07:58'),
(16, 20, 'logout', 'Đăng xuất khỏi hệ thống', NULL, NULL, '2025-12-13 11:08:51'),
(17, 20, 'login', 'Đăng nhập vào hệ thống', NULL, NULL, '2025-12-13 11:17:33'),
(18, 20, 'logout', 'Đăng xuất khỏi hệ thống', NULL, NULL, '2025-12-13 11:38:47'),
(19, 19, 'login', 'Đăng nhập vào hệ thống', NULL, NULL, '2025-12-13 11:38:53'),
(20, 19, 'logout', 'Đăng xuất khỏi hệ thống', NULL, NULL, '2025-12-13 11:46:37'),
(21, 20, 'login', 'Đăng nhập vào hệ thống', NULL, NULL, '2025-12-13 11:46:44'),
(22, 20, 'logout', 'Đăng xuất khỏi hệ thống', NULL, NULL, '2025-12-13 11:47:12'),
(23, 19, 'login', 'Đăng nhập vào hệ thống', NULL, NULL, '2025-12-13 11:47:18'),
(24, 19, 'cancel_order', 'Hủy đơn hàng: Sandrone (Hoàn 980.000đ)', 8, 'order', '2025-12-13 11:47:25'),
(25, 19, 'logout', 'Đăng xuất khỏi hệ thống', NULL, NULL, '2025-12-13 11:47:29'),
(26, 20, 'login', 'Đăng nhập vào hệ thống', NULL, NULL, '2025-12-13 11:47:36'),
(27, 20, 'logout', 'Đăng xuất khỏi hệ thống', NULL, NULL, '2025-12-13 11:50:54'),
(28, 19, 'login', 'Đăng nhập vào hệ thống', NULL, NULL, '2025-12-13 11:51:00'),
(29, 19, 'confirm_order', 'Xác nhận đơn hàng: Gwen ver tết', 9, 'order', '2025-12-13 12:05:59'),
(30, 19, 'confirm_order', 'Xác nhận đơn hàng: Gwen ver tết', 9, 'order', '2025-12-13 12:15:03'),
(31, 19, 'logout', 'Đăng xuất khỏi hệ thống', NULL, NULL, '2025-12-13 13:49:12'),
(32, 21, 'login', 'Đăng nhập vào hệ thống', NULL, NULL, '2025-12-13 14:35:59'),
(33, 21, 'logout', 'Đăng xuất khỏi hệ thống', NULL, NULL, '2025-12-13 14:37:14'),
(34, 22, 'login', 'Đăng nhập vào hệ thống', NULL, NULL, '2025-12-13 14:38:10'),
(35, 22, 'logout', 'Đăng xuất khỏi hệ thống', NULL, NULL, '2025-12-13 14:38:33'),
(36, 20, 'login', 'Đăng nhập vào hệ thống', NULL, NULL, '2025-12-13 14:38:45'),
(37, 20, 'logout', 'Đăng xuất khỏi hệ thống', NULL, NULL, '2025-12-13 14:40:53'),
(38, 19, 'login', 'Đăng nhập vào hệ thống', NULL, NULL, '2025-12-13 14:41:05'),
(39, 19, 'confirm_order', 'Xác nhận đơn hàng: Sandrone', 10, 'order', '2025-12-13 14:41:44'),
(40, 19, 'create_product', 'Thêm sản phẩm: haha', 35, 'product', '2025-12-13 14:42:42'),
(41, 19, 'update_product', 'Sửa sản phẩm: haha', 35, 'product', '2025-12-13 14:42:49'),
(42, 19, 'logout', 'Đăng xuất khỏi hệ thống', NULL, NULL, '2025-12-13 14:43:58'),
(43, 19, 'login', 'Đăng nhập vào hệ thống', NULL, NULL, '2025-12-13 14:44:32'),
(44, 19, 'delete_product', 'Xóa sản phẩm: haha', 35, 'product', '2025-12-13 14:44:37'),
(45, 19, 'logout', 'Đăng xuất khỏi hệ thống', NULL, NULL, '2025-12-13 14:44:39'),
(46, 23, 'login', 'Đăng nhập vào hệ thống', NULL, NULL, '2025-12-13 14:45:27'),
(47, 23, 'logout', 'Đăng xuất khỏi hệ thống', NULL, NULL, '2025-12-13 14:51:44'),
(48, 24, 'login', 'Đăng nhập vào hệ thống', NULL, NULL, '2025-12-13 14:52:24'),
(49, 24, 'logout', 'Đăng xuất khỏi hệ thống', NULL, NULL, '2025-12-13 14:53:19'),
(50, 20, 'login', 'Đăng nhập vào hệ thống', NULL, NULL, '2025-12-13 14:53:43'),
(51, 20, 'logout', 'Đăng xuất khỏi hệ thống', NULL, NULL, '2025-12-13 14:57:25'),
(52, 19, 'login', 'Đăng nhập vào hệ thống', NULL, NULL, '2025-12-13 14:57:34'),
(53, 19, 'confirm_order', 'Xác nhận đơn hàng: Sandrone', 12, 'order', '2025-12-13 14:57:45'),
(54, 19, 'shipped_order', 'Đánh dấu đã giao hàng: Sandrone', 12, 'order', '2025-12-13 14:57:51'),
(55, 19, 'complete_order', 'Hoàn thành đơn hàng: Sandrone và hoàn lại 700.000đ', 12, 'order', '2025-12-13 14:57:54'),
(56, 19, 'logout', 'Đăng xuất khỏi hệ thống', NULL, NULL, '2025-12-13 14:58:07'),
(57, 20, 'login', 'Đăng nhập vào hệ thống', NULL, NULL, '2025-12-13 14:58:21'),
(58, 19, 'login', 'Đăng nhập vào hệ thống', NULL, NULL, '2025-12-14 05:13:55'),
(59, 19, 'cancel_order', 'Hủy đơn hàng: Sandrone (Hoàn 980.000đ)', 11, 'order', '2025-12-14 05:14:07'),
(60, 19, 'create_product', 'Thêm sản phẩm: meo meoe', 36, 'product', '2025-12-14 05:14:31'),
(61, 19, 'delete_product', 'Xóa sản phẩm: meo meoe', 36, 'product', '2025-12-14 05:18:44'),
(62, 19, 'logout', 'Đăng xuất khỏi hệ thống', NULL, NULL, '2025-12-14 05:22:10'),
(63, 19, 'login', 'Đăng nhập vào hệ thống', NULL, NULL, '2025-12-14 05:28:19'),
(64, 19, 'create_product', 'Thêm sản phẩm: meo meoe', 37, 'product', '2025-12-14 05:49:35'),
(65, 19, 'logout', 'Đăng xuất khỏi hệ thống', NULL, NULL, '2025-12-14 05:58:07'),
(66, 19, 'login', 'Đăng nhập vào hệ thống', NULL, NULL, '2025-12-14 05:58:38'),
(67, 19, 'delete_product', 'Xóa sản phẩm: meo meoe', 37, 'product', '2025-12-14 06:02:49'),
(68, 19, 'create_product', 'Thêm sản phẩm: meo meoe', 38, 'product', '2025-12-14 06:06:00'),
(69, 19, 'delete_product', 'Xóa sản phẩm: meo meoe', 38, 'product', '2025-12-14 06:07:53'),
(70, 19, 'create_product', 'Thêm sản phẩm: meo meoe', 39, 'product', '2025-12-14 06:09:39'),
(71, 19, 'delete_product', 'Xóa sản phẩm: meo meoe', 39, 'product', '2025-12-14 06:10:44'),
(72, 19, 'create_product', 'Thêm sản phẩm: meo meoe', 40, 'product', '2025-12-14 06:17:20'),
(73, 19, 'logout', 'Đăng xuất khỏi hệ thống', NULL, NULL, '2025-12-14 06:20:05'),
(74, 19, 'login', 'Đăng nhập vào hệ thống', NULL, NULL, '2025-12-14 06:20:14'),
(75, 19, 'logout', 'Đăng xuất khỏi hệ thống', NULL, NULL, '2025-12-14 06:35:13'),
(76, 20, 'login', 'Đăng nhập vào hệ thống', NULL, NULL, '2025-12-14 06:35:25'),
(77, 20, 'logout', 'Đăng xuất khỏi hệ thống', NULL, NULL, '2025-12-14 07:13:02'),
(78, 19, 'login', 'Đăng nhập vào hệ thống', NULL, NULL, '2025-12-14 07:13:09'),
(79, 19, 'delete_product', 'Xóa sản phẩm: meo meoe', 40, 'product', '2025-12-14 07:13:16'),
(80, 19, 'create_product', 'Thêm sản phẩm: meo meoe', 41, 'product', '2025-12-14 07:13:30'),
(81, 19, 'logout', 'Đăng xuất khỏi hệ thống', NULL, NULL, '2025-12-14 07:13:34'),
(82, 20, 'login', 'Đăng nhập vào hệ thống', NULL, NULL, '2025-12-14 07:13:40'),
(83, 20, 'logout', 'Đăng xuất khỏi hệ thống', NULL, NULL, '2025-12-14 07:20:56'),
(84, 19, 'login', 'Đăng nhập vào hệ thống', NULL, NULL, '2025-12-14 07:21:06'),
(85, 19, 'shipped_order', 'Đánh dấu đã giao hàng: Gwen ver tết', 9, 'order', '2025-12-14 07:21:18'),
(86, 19, 'complete_order', 'Hoàn thành đơn hàng: Gwen ver tết và hoàn lại 800.000đ', 9, 'order', '2025-12-14 07:21:20'),
(87, 19, 'shipped_order', 'Đánh dấu đã giao hàng: Gwen ver tết', 9, 'order', '2025-12-14 07:21:21'),
(88, 19, 'shipped_order', 'Đánh dấu đã giao hàng: Sandrone', 10, 'order', '2025-12-14 07:21:34'),
(89, 19, 'complete_order', 'Hoàn thành đơn hàng: Sandrone và hoàn lại 700.000đ', 10, 'order', '2025-12-14 07:21:37'),
(90, 19, 'logout', 'Đăng xuất khỏi hệ thống', NULL, NULL, '2025-12-14 07:21:54'),
(91, 19, 'login', 'Đăng nhập vào hệ thống', NULL, NULL, '2025-12-14 07:22:06'),
(92, 19, 'delete_product', 'Xóa sản phẩm: meo meoe', 41, 'product', '2025-12-14 07:22:11'),
(93, 19, 'create_product', 'Thêm sản phẩm: meo meoe', 42, 'product', '2025-12-14 07:22:26'),
(94, 19, 'logout', 'Đăng xuất khỏi hệ thống', NULL, NULL, '2025-12-14 07:22:42'),
(95, 19, 'login', 'Đăng nhập vào hệ thống', NULL, NULL, '2025-12-14 07:29:53'),
(96, 19, 'logout', 'Đăng xuất khỏi hệ thống', NULL, NULL, '2025-12-14 07:37:59'),
(97, 20, 'login', 'Đăng nhập vào hệ thống', NULL, NULL, '2025-12-14 07:38:05'),
(98, 20, 'logout', 'Đăng xuất khỏi hệ thống', NULL, NULL, '2025-12-14 07:43:48'),
(99, 19, 'login', 'Đăng nhập vào hệ thống', NULL, NULL, '2025-12-14 07:43:59'),
(100, 19, 'confirm_order', 'Xác nhận đơn hàng: Ahri', 13, 'order', '2025-12-14 07:44:09'),
(101, 19, 'confirm_order', 'Xác nhận đơn hàng: Ahri', 13, 'order', '2025-12-14 07:45:19'),
(102, 19, 'logout', 'Đăng xuất khỏi hệ thống', NULL, NULL, '2025-12-14 07:45:36'),
(103, 20, 'login', 'Đăng nhập vào hệ thống', NULL, NULL, '2025-12-14 07:45:49'),
(104, 20, 'logout', 'Đăng xuất khỏi hệ thống', NULL, NULL, '2025-12-14 07:46:08'),
(105, 19, 'login', 'Đăng nhập vào hệ thống', NULL, NULL, '2025-12-14 07:51:01'),
(106, 19, 'logout', 'Đăng xuất khỏi hệ thống', NULL, NULL, '2025-12-14 08:02:42'),
(107, 20, 'login', 'Đăng nhập vào hệ thống', NULL, NULL, '2025-12-14 08:02:48'),
(108, 20, 'logout', 'Đăng xuất khỏi hệ thống', NULL, NULL, '2025-12-14 08:05:21'),
(109, 19, 'login', 'Đăng nhập vào hệ thống', NULL, NULL, '2025-12-14 08:05:30'),
(110, 19, 'complete_order', 'Hoàn thành đơn hàng: Gwen ver tết (Đã hoàn tiền trước đó)', 9, 'order', '2025-12-14 08:05:38'),
(111, 19, 'confirm_order', 'Xác nhận đơn hàng: The Herta', 14, 'order', '2025-12-14 08:05:51'),
(112, 19, 'logout', 'Đăng xuất khỏi hệ thống', NULL, NULL, '2025-12-14 08:05:59'),
(113, 20, 'login', 'Đăng nhập vào hệ thống', NULL, NULL, '2025-12-14 08:06:09'),
(114, 20, 'logout', 'Đăng xuất khỏi hệ thống', NULL, NULL, '2025-12-14 08:56:14'),
(115, 19, 'login', 'Đăng nhập vào hệ thống', NULL, NULL, '2025-12-14 10:07:52'),
(116, 19, 'login', 'Đăng nhập vào hệ thống', NULL, NULL, '2025-12-15 03:25:51'),
(117, 19, 'delete_product', 'Xóa sản phẩm: meo meoe', 42, 'product', '2025-12-15 03:26:14'),
(118, 19, 'create_product', 'Thêm sản phẩm: meo meoe', 43, 'product', '2025-12-15 03:26:53'),
(119, 19, 'update_product', 'Sửa sản phẩm: meo meoe', 43, 'product', '2025-12-15 03:27:04'),
(120, 19, 'logout', 'Đăng xuất khỏi hệ thống', NULL, NULL, '2025-12-15 03:27:21'),
(121, 20, 'login', 'Đăng nhập vào hệ thống', NULL, NULL, '2025-12-15 03:27:28'),
(122, 20, 'logout', 'Đăng xuất khỏi hệ thống', NULL, NULL, '2025-12-15 03:36:00'),
(123, 19, 'login', 'Đăng nhập vào hệ thống', NULL, NULL, '2025-12-15 03:36:08'),
(124, 19, 'delete_product', 'Xóa sản phẩm: meo meoe', 43, 'product', '2025-12-15 03:36:14'),
(125, 19, 'confirm_order', 'Xác nhận đơn hàng: Citlali', 15, 'order', '2025-12-15 03:36:22'),
(126, 19, 'confirm_order', 'Xác nhận đơn hàng: Citlali', 15, 'order', '2025-12-15 03:36:25'),
(127, 19, 'shipped_order', 'Đánh dấu đã giao hàng: Citlali', 15, 'order', '2025-12-15 03:36:38'),
(128, 19, 'complete_order', 'Hoàn thành đơn hàng: Citlali và hoàn lại 800.000đ', 15, 'order', '2025-12-15 03:36:41'),
(129, 19, 'logout', 'Đăng xuất khỏi hệ thống', NULL, NULL, '2025-12-15 03:36:44'),
(130, 20, 'login', 'Đăng nhập vào hệ thống', NULL, NULL, '2025-12-15 03:37:05'),
(131, 20, 'logout', 'Đăng xuất khỏi hệ thống', NULL, NULL, '2025-12-15 03:38:23'),
(132, 19, 'login', 'Đăng nhập vào hệ thống', NULL, NULL, '2025-12-15 03:38:29'),
(133, 19, 'logout', 'Đăng xuất khỏi hệ thống', NULL, NULL, '2025-12-15 03:38:51'),
(134, 20, 'login', 'Đăng nhập vào hệ thống', NULL, NULL, '2025-12-15 03:38:59'),
(135, 20, 'logout', 'Đăng xuất khỏi hệ thống', NULL, NULL, '2025-12-15 15:59:36'),
(136, 19, 'login', 'Đăng nhập vào hệ thống', NULL, NULL, '2025-12-15 15:59:45'),
(137, 19, 'login', 'Đăng nhập vào hệ thống', NULL, NULL, '2025-12-16 16:54:16'),
(138, 20, 'login', 'Đăng nhập vào hệ thống', NULL, NULL, '2025-12-16 16:58:06'),
(139, 19, 'logout', 'Đăng xuất khỏi hệ thống', NULL, NULL, '2025-12-16 17:11:54'),
(140, 19, 'login', 'Đăng nhập vào hệ thống', NULL, NULL, '2025-12-16 17:20:44'),
(141, 19, 'logout', 'Đăng xuất khỏi hệ thống', NULL, NULL, '2025-12-16 17:21:34'),
(142, 20, 'login', 'Đăng nhập vào hệ thống', NULL, NULL, '2025-12-16 17:22:22'),
(143, 20, 'logout', 'Đăng xuất khỏi hệ thống', NULL, NULL, '2025-12-16 18:25:22'),
(144, 19, 'login', 'Đăng nhập vào hệ thống', NULL, NULL, '2025-12-16 18:26:59'),
(145, 19, 'logout', 'Đăng xuất khỏi hệ thống', NULL, NULL, '2025-12-16 18:28:42'),
(146, 19, 'login', 'Đăng nhập vào hệ thống', NULL, NULL, '2025-12-16 18:28:49'),
(147, 19, 'login', 'Đăng nhập vào hệ thống', NULL, NULL, '2025-12-16 19:06:49'),
(148, 19, 'login', 'Đăng nhập vào hệ thống', NULL, NULL, '2025-12-16 19:10:59'),
(149, 19, 'create_product', 'Thêm sản phẩm: mâmma', 44, 'product', '2025-12-16 19:19:07'),
(150, 19, 'delete_product', 'Xóa sản phẩm: mâmma', 44, 'product', '2025-12-16 19:28:53'),
(151, 20, 'logout', 'Đăng xuất khỏi hệ thống', NULL, NULL, '2025-12-16 19:29:04'),
(152, 19, 'login', 'Đăng nhập vào hệ thống', NULL, NULL, '2025-12-16 19:29:15'),
(153, 19, 'logout', 'Đăng xuất khỏi hệ thống', NULL, NULL, '2025-12-16 20:28:30'),
(154, 19, 'login', 'Đăng nhập vào hệ thống', NULL, NULL, '2025-12-16 20:28:42'),
(155, 19, 'logout', 'Đăng xuất khỏi hệ thống', NULL, NULL, '2025-12-16 20:34:45'),
(156, 20, 'login', 'Đăng nhập vào hệ thống', NULL, NULL, '2025-12-16 20:34:51'),
(157, 20, 'logout', 'Đăng xuất khỏi hệ thống', NULL, NULL, '2025-12-16 20:40:22'),
(158, 19, 'login', 'Đăng nhập vào hệ thống', NULL, NULL, '2025-12-16 20:40:30'),
(159, 19, 'logout', 'Đăng xuất khỏi hệ thống', NULL, NULL, '2025-12-16 21:08:57'),
(160, 20, 'login', 'Đăng nhập vào hệ thống', NULL, NULL, '2025-12-16 21:56:59'),
(161, 19, 'logout', 'Đăng xuất khỏi hệ thống', NULL, NULL, '2025-12-16 22:08:29'),
(162, 20, 'login', 'Đăng nhập vào hệ thống', NULL, NULL, '2025-12-16 22:08:38'),
(163, 20, 'logout', 'Đăng xuất khỏi hệ thống', NULL, NULL, '2025-12-16 22:20:05'),
(164, 19, 'login', 'Đăng nhập vào hệ thống', NULL, NULL, '2025-12-16 22:20:18'),
(165, 19, 'logout', 'Đăng xuất khỏi hệ thống', NULL, NULL, '2025-12-16 22:27:25'),
(166, 20, 'login', 'Đăng nhập vào hệ thống', NULL, NULL, '2025-12-16 22:34:20'),
(167, 20, 'logout', 'Đăng xuất khỏi hệ thống', NULL, NULL, '2025-12-16 22:37:04'),
(168, 19, 'login', 'Đăng nhập vào hệ thống', NULL, NULL, '2025-12-16 22:37:12'),
(169, 19, 'confirm_order', 'Xác nhận đơn hàng: Sandrone', 16, 'order', '2025-12-16 22:37:21'),
(170, 19, 'shipped_order', 'Đánh dấu đã giao hàng: Sandrone', 16, 'order', '2025-12-16 22:37:31'),
(171, 19, 'complete_order', 'Hoàn thành đơn hàng: Sandrone và hoàn lại 700.000đ', 16, 'order', '2025-12-16 22:37:36'),
(172, 19, 'logout', 'Đăng xuất khỏi hệ thống', NULL, NULL, '2025-12-16 22:38:36'),
(173, 20, 'login', 'Đăng nhập vào hệ thống', NULL, NULL, '2025-12-16 22:38:50'),
(174, 20, 'submit_review', 'Đánh giá sản phẩm: Sandrone (5 sao)', 4, 'review', '2025-12-16 22:39:11'),
(175, 20, 'logout', 'Đăng xuất khỏi hệ thống', NULL, NULL, '2025-12-16 22:48:47'),
(176, 19, 'login', 'Đăng nhập vào hệ thống', NULL, NULL, '2025-12-16 22:48:58'),
(177, 20, 'logout', 'Đăng xuất khỏi hệ thống', NULL, NULL, '2025-12-16 23:04:34'),
(178, 19, 'login', 'Đăng nhập vào hệ thống', NULL, NULL, '2025-12-16 23:08:17'),
(179, 19, 'logout', 'Đăng xuất khỏi hệ thống', NULL, NULL, '2025-12-16 23:18:44'),
(180, 20, 'login', 'Đăng nhập vào hệ thống', NULL, NULL, '2025-12-16 23:18:51'),
(181, 20, 'logout', 'Đăng xuất khỏi hệ thống', NULL, NULL, '2025-12-16 23:19:16'),
(182, 19, 'login', 'Đăng nhập vào hệ thống', NULL, NULL, '2025-12-16 23:19:23'),
(183, 19, 'create_product', 'Thêm sản phẩm: meo meoe', 48, 'product', '2025-12-16 23:20:05'),
(184, 19, 'logout', 'Đăng xuất khỏi hệ thống', NULL, NULL, '2025-12-16 23:23:35'),
(185, 19, 'login', 'Đăng nhập vào hệ thống', NULL, NULL, '2025-12-16 23:26:15'),
(186, 19, 'delete_product', 'Xóa sản phẩm: meo meoe', 48, 'product', '2025-12-16 23:29:54'),
(187, 19, 'create_product', 'Thêm sản phẩm: meo meoe', 49, 'product', '2025-12-16 23:30:09'),
(188, 19, 'delete_product', 'Xóa sản phẩm: meo meoe', 49, 'product', '2025-12-16 23:30:20'),
(189, 19, 'review_response', 'Phản hồi đánh giá #4', 4, 'review', '2025-12-16 23:32:29'),
(190, 19, 'review_response', 'Phản hồi đánh giá #4', 4, 'review', '2025-12-16 23:34:48'),
(191, 19, 'review_response', 'Phản hồi đánh giá #4', 4, 'review', '2025-12-16 23:35:40'),
(192, 19, 'logout', 'Đăng xuất khỏi hệ thống', NULL, NULL, '2025-12-16 23:38:13'),
(193, 20, 'login', 'Đăng nhập vào hệ thống', NULL, NULL, '2025-12-16 23:38:22'),
(194, 20, 'logout', 'Đăng xuất khỏi hệ thống', NULL, NULL, '2025-12-16 23:56:35'),
(195, 19, 'login', 'Đăng nhập vào hệ thống', NULL, NULL, '2025-12-16 23:56:54'),
(196, 19, 'logout', 'Đăng xuất khỏi hệ thống', NULL, NULL, '2025-12-17 00:07:51'),
(197, 20, 'login', 'Đăng nhập vào hệ thống', NULL, NULL, '2025-12-17 00:08:00'),
(198, 20, 'logout', 'Đăng xuất khỏi hệ thống', NULL, NULL, '2025-12-17 00:12:49'),
(199, 19, 'login', 'Đăng nhập vào hệ thống', NULL, NULL, '2025-12-17 00:12:58'),
(200, 19, 'confirm_order', 'Xác nhận đơn hàng: Durin', 17, 'order', '2025-12-17 00:13:06'),
(201, 19, 'logout', 'Đăng xuất khỏi hệ thống', NULL, NULL, '2025-12-17 00:14:16'),
(202, 20, 'login', 'Đăng nhập vào hệ thống', NULL, NULL, '2025-12-17 00:14:24'),
(203, 20, 'logout', 'Đăng xuất khỏi hệ thống', NULL, NULL, '2025-12-17 00:15:05'),
(204, 19, 'login', 'Đăng nhập vào hệ thống', NULL, NULL, '2025-12-17 00:15:20'),
(205, 19, 'confirm_order', 'Xác nhận đơn hàng: Alice', 18, 'order', '2025-12-17 00:15:33'),
(206, 19, 'confirm_order', 'Xác nhận đơn hàng: Alice', 18, 'order', '2025-12-17 00:18:29'),
(207, 19, 'logout', 'Đăng xuất khỏi hệ thống', NULL, NULL, '2025-12-17 00:41:37'),
(208, 19, 'logout', 'Đăng xuất khỏi hệ thống', NULL, NULL, '2025-12-17 01:54:00'),
(209, 19, 'login', 'Đăng nhập vào hệ thống', NULL, NULL, '2025-12-17 02:03:16'),
(210, 19, 'logout', 'Đăng xuất khỏi hệ thống', NULL, NULL, '2025-12-17 02:03:25'),
(211, 19, 'login', 'Đăng nhập vào hệ thống', NULL, NULL, '2025-12-17 02:08:03'),
(212, 19, 'delete_product', 'Xóa sản phẩm: Xayah', 18, 'product', '2025-12-17 02:12:38'),
(213, 19, 'logout', 'Đăng xuất khỏi hệ thống', NULL, NULL, '2025-12-17 02:12:45'),
(214, 20, 'login', 'Đăng nhập vào hệ thống', NULL, NULL, '2025-12-17 02:13:02'),
(215, 20, 'logout', 'Đăng xuất khỏi hệ thống', NULL, NULL, '2025-12-17 02:31:42'),
(216, 19, 'login', 'Đăng nhập vào hệ thống', NULL, NULL, '2025-12-17 02:31:53'),
(217, 19, 'create_product', 'Thêm sản phẩm: mâmma', 50, 'product', '2025-12-17 02:32:49'),
(218, 19, 'update_product', 'Sửa sản phẩm: mâmmaaaa', 50, 'product', '2025-12-17 02:33:00'),
(219, 19, 'logout', 'Đăng xuất khỏi hệ thống', NULL, NULL, '2025-12-17 02:33:22'),
(220, 20, 'login', 'Đăng nhập vào hệ thống', NULL, NULL, '2025-12-17 02:33:32'),
(221, 20, 'logout', 'Đăng xuất khỏi hệ thống', NULL, NULL, '2025-12-17 03:00:51'),
(222, 19, 'login', 'Đăng nhập vào hệ thống', NULL, NULL, '2025-12-17 03:01:02'),
(223, 19, 'delete_product', 'Xóa sản phẩm: mâmmaaaa', 50, 'product', '2025-12-17 03:40:24'),
(224, 19, 'logout', 'Đăng xuất khỏi hệ thống', NULL, NULL, '2025-12-17 04:03:18'),
(225, 19, 'login', 'Đăng nhập vào hệ thống', NULL, NULL, '2025-12-17 04:06:43'),
(226, 19, 'logout', 'Đăng xuất khỏi hệ thống', NULL, NULL, '2025-12-17 04:08:32'),
(227, 19, 'login', 'Đăng nhập vào hệ thống', NULL, NULL, '2025-12-17 04:13:09'),
(228, 19, 'logout', 'Đăng xuất khỏi hệ thống', NULL, NULL, '2025-12-17 04:13:14'),
(229, 20, 'login', 'Đăng nhập vào hệ thống', NULL, NULL, '2025-12-17 04:15:32'),
(230, 20, 'logout', 'Đăng xuất khỏi hệ thống', NULL, NULL, '2025-12-17 04:18:31'),
(231, 19, 'login', 'Đăng nhập vào hệ thống', NULL, NULL, '2025-12-17 04:18:44'),
(232, 19, 'confirm_order', 'Xác nhận đơn hàng: Alice', 19, 'order', '2025-12-17 04:18:54'),
(233, 19, 'create_product', 'Thêm sản phẩm: mâmma', 51, 'product', '2025-12-17 04:19:55'),
(234, 19, 'update_product', 'Sửa sản phẩm: mâmma', 51, 'product', '2025-12-17 04:20:04'),
(235, 19, 'logout', 'Đăng xuất khỏi hệ thống', NULL, NULL, '2025-12-17 04:20:35'),
(236, 20, 'login', 'Đăng nhập vào hệ thống', NULL, NULL, '2025-12-17 04:20:56'),
(237, 20, 'logout', 'Đăng xuất khỏi hệ thống', NULL, NULL, '2025-12-17 04:22:03'),
(238, 19, 'login', 'Đăng nhập vào hệ thống', NULL, NULL, '2025-12-17 04:22:16'),
(239, 19, 'shipped_order', 'Đánh dấu đã giao hàng: Alice', 19, 'order', '2025-12-17 04:22:29'),
(240, 19, 'complete_order', 'Hoàn thành đơn hàng: Alice và hoàn lại 700.000đ', 19, 'order', '2025-12-17 04:22:34'),
(241, 19, 'logout', 'Đăng xuất khỏi hệ thống', NULL, NULL, '2025-12-17 04:22:46'),
(242, 20, 'login', 'Đăng nhập vào hệ thống', NULL, NULL, '2025-12-17 04:22:57'),
(243, 20, 'submit_review', 'Đánh giá sản phẩm: Alice (5 sao)', 5, 'review', '2025-12-17 04:23:34'),
(244, 19, 'login', 'Đăng nhập vào hệ thống', NULL, NULL, '2025-12-17 04:25:25'),
(245, 19, 'logout', 'Đăng xuất khỏi hệ thống', NULL, NULL, '2025-12-17 04:25:30'),
(246, 19, 'delete_product', 'Xóa sản phẩm: mâmma', 51, 'product', '2025-12-19 04:33:41'),
(247, 20, 'login', 'Đăng nhập vào hệ thống', NULL, NULL, '2025-12-19 05:34:59'),
(248, 20, 'logout', 'Đăng xuất khỏi hệ thống', NULL, NULL, '2025-12-19 05:38:43'),
(249, 19, 'login', 'Đăng nhập vào hệ thống', NULL, NULL, '2025-12-19 05:38:51'),
(250, 20, 'login', 'Đăng nhập vào hệ thống', NULL, NULL, '2025-12-19 05:46:16'),
(251, 19, 'logout', 'Đăng xuất khỏi hệ thống', NULL, NULL, '2025-12-19 05:48:54'),
(252, 20, 'login', 'Đăng nhập vào hệ thống', NULL, NULL, '2025-12-19 05:49:03'),
(253, 20, 'login', 'Đăng nhập vào hệ thống', NULL, NULL, '2025-12-19 06:06:36'),
(254, 19, 'login', 'Đăng nhập vào hệ thống', NULL, NULL, '2025-12-19 07:02:21'),
(255, 20, 'logout', 'Đăng xuất khỏi hệ thống', NULL, NULL, '2025-12-19 07:02:38'),
(256, 19, 'login', 'Đăng nhập vào hệ thống', NULL, NULL, '2025-12-19 07:02:51'),
(257, 20, 'login', 'Đăng nhập vào hệ thống', NULL, NULL, '2025-12-19 07:09:04'),
(258, 19, 'login', 'Đăng nhập vào hệ thống', NULL, NULL, '2025-12-19 07:09:54'),
(259, 20, 'login', 'Đăng nhập vào hệ thống', NULL, NULL, '2025-12-19 07:13:05'),
(260, 20, 'login', 'Đăng nhập vào hệ thống', NULL, NULL, '2025-12-19 07:20:36'),
(261, 19, 'login', 'Đăng nhập vào hệ thống', NULL, NULL, '2025-12-19 07:20:46'),
(262, 20, 'login', 'Đăng nhập vào hệ thống', NULL, NULL, '2025-12-19 07:25:16'),
(263, 19, 'login', 'Đăng nhập vào hệ thống', NULL, NULL, '2025-12-19 07:30:43'),
(264, 20, 'login', 'Đăng nhập vào hệ thống', NULL, NULL, '2025-12-19 07:47:57'),
(265, 19, 'update_product', 'Sửa sản phẩm: Sandroneeeeeeeeeeeee', 33, 'product', '2025-12-19 08:27:51'),
(266, 19, 'create_product', 'Thêm sản phẩm: Sandroneeeeeeeeeeeeeeeeeeeeee', 52, 'product', '2025-12-19 08:28:03'),
(267, 19, 'login', 'Đăng nhập vào hệ thống', NULL, NULL, '2025-12-19 08:29:14'),
(268, 19, 'delete_product', 'Xóa sản phẩm: Sandroneeeeeeeeeeeeeeeeeeeeee', 52, 'product', '2025-12-19 08:31:29'),
(269, 19, 'delete_product', 'Xóa sản phẩm: Sandroneeeeeeeeeeeee', 33, 'product', '2025-12-19 08:31:33'),
(270, 26, 'login', 'Đăng nhập vào hệ thống', NULL, NULL, '2025-12-19 08:33:55'),
(271, 19, 'login', 'Đăng nhập vào hệ thống', NULL, NULL, '2025-12-19 08:36:55'),
(272, 26, 'login', 'Đăng nhập vào hệ thống', NULL, NULL, '2025-12-19 08:38:49'),
(273, 19, 'login', 'Đăng nhập vào hệ thống', NULL, NULL, '2025-12-19 08:45:13'),
(274, 19, 'reply_review', 'Phản hồi đánh giá #5', 5, 'review', '2025-12-19 08:45:56'),
(275, 19, 'logout', 'Đăng xuất khỏi hệ thống', NULL, NULL, '2025-12-19 08:46:40'),
(276, 26, 'login', 'Đăng nhập vào hệ thống', NULL, NULL, '2025-12-19 08:47:34'),
(277, 26, 'logout', 'Đăng xuất khỏi hệ thống', NULL, NULL, '2025-12-19 08:48:21'),
(278, 23, 'login', 'Đăng nhập vào hệ thống', NULL, NULL, '2025-12-19 08:49:28'),
(279, 19, 'login', 'Đăng nhập vào hệ thống', NULL, NULL, '2025-12-19 08:50:59'),
(280, 23, 'login', 'Đăng nhập vào hệ thống', NULL, NULL, '2025-12-19 09:00:55'),
(281, 26, 'login', 'Đăng nhập vào hệ thống', NULL, NULL, '2025-12-19 09:36:29'),
(282, 26, 'logout', 'Đăng xuất khỏi hệ thống', NULL, NULL, '2025-12-19 09:36:45'),
(283, 19, 'login', 'Đăng nhập vào hệ thống', NULL, NULL, '2025-12-19 09:36:50'),
(284, 20, 'login', 'Đăng nhập vào hệ thống', NULL, NULL, '2025-12-19 15:25:29'),
(285, 26, 'login', 'Đăng nhập vào hệ thống', NULL, NULL, '2025-12-19 15:26:05'),
(286, 19, 'login', 'Đăng nhập vào hệ thống', NULL, NULL, '2025-12-19 15:30:29'),
(287, 19, 'delete_product', 'Xóa sản phẩm: aaaa', 53, 'product', '2025-12-19 15:36:29'),
(288, 20, 'login', 'Đăng nhập vào hệ thống', NULL, NULL, '2025-12-19 15:36:41'),
(289, 20, 'login', 'Đăng nhập vào hệ thống', NULL, NULL, '2025-12-19 15:41:03'),
(290, 20, 'login', 'Đăng nhập vào hệ thống', NULL, NULL, '2025-12-20 03:44:29'),
(291, 19, 'login', 'Đăng nhập vào hệ thống', NULL, NULL, '2025-12-20 03:44:37'),
(292, 20, 'login', 'Đăng nhập vào hệ thống', NULL, NULL, '2025-12-20 04:49:56'),
(293, 20, 'login', 'Đăng nhập vào hệ thống', NULL, NULL, '2025-12-20 16:09:19'),
(294, 20, 'login', 'Đăng nhập vào hệ thống', NULL, NULL, '2025-12-20 16:15:59'),
(295, 20, 'login', 'Đăng nhập vào hệ thống', NULL, NULL, '2025-12-20 16:16:15'),
(296, 19, 'login', 'Đăng nhập vào hệ thống', NULL, NULL, '2025-12-20 16:32:47'),
(297, 19, 'login', 'Đăng nhập vào hệ thống', NULL, NULL, '2025-12-20 16:33:02'),
(298, 19, 'login', 'Đăng nhập vào hệ thống', NULL, NULL, '2025-12-20 16:34:23'),
(299, 19, 'login', 'Đăng nhập vào hệ thống', NULL, NULL, '2025-12-20 16:36:29'),
(300, 19, 'login', 'Đăng nhập vào hệ thống', NULL, NULL, '2025-12-20 16:42:21'),
(301, 19, 'login', 'Đăng nhập vào hệ thống', NULL, NULL, '2025-12-20 16:56:16'),
(302, 19, 'create_product', 'Thêm sản phẩm: aaa', 54, 'product', '2025-12-20 17:19:23'),
(303, 19, 'delete_product', 'Xóa sản phẩm: aaa', 54, 'product', '2025-12-20 17:20:07'),
(304, 20, 'login', 'Đăng nhập vào hệ thống', NULL, NULL, '2025-12-21 16:11:43'),
(305, 20, 'create_order', 'Tạo đơn thuê: The Herta', 20, 'order', '2025-12-21 16:51:17'),
(306, 19, 'login', 'Đăng nhập vào hệ thống', NULL, NULL, '2025-12-21 16:51:39'),
(307, 20, 'login', 'Đăng nhập vào hệ thống', NULL, NULL, '2025-12-21 16:54:06'),
(308, 20, 'login', 'Đăng nhập vào hệ thống', NULL, NULL, '2025-12-21 17:00:04'),
(309, 20, 'cancel_order', 'Hủy đơn hàng: The Herta', 20, 'order', '2025-12-21 17:05:16'),
(310, 20, 'create_order', 'Tạo đơn thuê: Durin', 21, 'order', '2025-12-21 17:06:10'),
(311, 19, 'login', 'Đăng nhập vào hệ thống', NULL, NULL, '2025-12-21 17:10:20'),
(312, 20, 'login', 'Đăng nhập vào hệ thống', NULL, NULL, '2025-12-21 17:10:30'),
(313, 25, 'login', 'Đăng nhập vào hệ thống', NULL, NULL, '2025-12-21 17:10:52'),
(314, 25, 'create_order', 'Tạo đơn thuê: Durin', 22, 'order', '2025-12-21 17:16:24'),
(315, 25, 'cancel_order', 'Hủy đơn hàng: Durin', 22, 'order', '2025-12-21 17:18:15'),
(316, 19, 'login', 'Đăng nhập vào hệ thống', NULL, NULL, '2025-12-21 17:23:22'),
(317, 19, 'confirm_order', 'Xác nhận đơn hàng: Durin', 21, 'order', '2025-12-21 17:23:36'),
(318, 19, 'shipped_order', 'Đánh dấu đã giao hàng: Durin', 21, 'order', '2025-12-21 17:26:14'),
(319, 19, 'complete_order', 'Hoàn thành đơn hàng: Durin (Đã hoàn tiền trước đó)', 21, 'order', '2025-12-21 17:26:24'),
(320, 20, 'login', 'Đăng nhập vào hệ thống', NULL, NULL, '2025-12-21 17:27:10'),
(321, 19, 'login', 'Đăng nhập vào hệ thống', NULL, NULL, '2025-12-21 17:29:10'),
(322, 20, 'login', 'Đăng nhập vào hệ thống', NULL, NULL, '2025-12-22 04:13:25'),
(323, 19, 'login', 'Đăng nhập vào hệ thống', NULL, NULL, '2025-12-22 04:16:11'),
(324, 19, 'reply_review', 'Phản hồi đánh giá #6', 6, 'review', '2025-12-22 04:17:00'),
(325, 20, 'login', 'Đăng nhập vào hệ thống', NULL, NULL, '2025-12-22 04:17:44'),
(326, 19, 'login', 'Đăng nhập vào hệ thống', NULL, NULL, '2025-12-22 04:25:09'),
(327, 19, 'create_product', 'Thêm sản phẩm: hjj', 55, 'product', '2025-12-22 04:25:52'),
(328, 19, 'delete_product', 'Xóa sản phẩm: hjj', 55, 'product', '2025-12-22 04:32:58'),
(329, 19, 'create_product', 'Thêm sản phẩm: ugjh', 56, 'product', '2025-12-22 04:33:31'),
(330, 20, 'login', 'Đăng nhập vào hệ thống', NULL, NULL, '2025-12-22 06:28:28'),
(331, 20, 'create_order', 'Tạo đơn thuê: Columbina', 23, 'order', '2025-12-22 06:43:52'),
(332, 20, 'cancel_order', 'Hủy đơn hàng: Columbina', 23, 'order', '2025-12-22 06:45:01'),
(333, 19, 'login', 'Đăng nhập vào hệ thống', NULL, NULL, '2025-12-22 15:44:04'),
(334, 20, 'login', 'Đăng nhập vào hệ thống', NULL, NULL, '2025-12-23 19:26:46'),
(335, 19, 'login', 'Đăng nhập vào hệ thống', NULL, NULL, '2025-12-23 19:29:04'),
(336, 19, 'delete_product', 'Xóa sản phẩm: ugjh', 56, 'product', '2025-12-23 19:29:20'),
(337, 20, 'login', 'Đăng nhập vào hệ thống', NULL, NULL, '2025-12-24 01:03:16'),
(338, 20, 'create_order', 'Tạo đơn thuê: Yae Miko', 24, 'order', '2025-12-24 01:04:24'),
(339, 19, 'login', 'Đăng nhập vào hệ thống', NULL, NULL, '2025-12-24 01:04:57'),
(340, 19, 'create_product', 'Thêm sản phẩm: vdvd', 57, 'product', '2025-12-24 01:05:45'),
(341, 19, 'delete_product', 'Xóa sản phẩm: vdvd', 57, 'product', '2025-12-24 01:06:11'),
(342, 19, 'confirm_order', 'Xác nhận đơn hàng: Yae Miko', 24, 'order', '2025-12-24 01:06:21'),
(343, 19, 'shipped_order', 'Đánh dấu đã giao hàng: Yae Miko', 24, 'order', '2025-12-24 01:06:29'),
(344, 19, 'complete_order', 'Hoàn thành đơn hàng: Yae Miko (Đã hoàn tiền trước đó)', 24, 'order', '2025-12-24 01:06:41'),
(345, 20, 'login', 'Đăng nhập vào hệ thống', NULL, NULL, '2025-12-24 01:07:18'),
(346, 20, 'login', 'Đăng nhập vào hệ thống', NULL, NULL, '2025-12-24 01:33:50'),
(347, 20, 'login', 'Đăng nhập vào hệ thống', NULL, NULL, '2025-12-24 01:52:43'),
(348, 20, 'create_order', 'Tạo đơn thuê: Jett', 25, 'order', '2025-12-24 01:55:39'),
(349, 19, 'login', 'Đăng nhập vào hệ thống', NULL, NULL, '2025-12-24 01:56:24'),
(350, 19, 'create_product', 'Thêm sản phẩm: aaa', 58, 'product', '2025-12-24 01:57:41'),
(351, 19, 'delete_product', 'Xóa sản phẩm: aaa', 58, 'product', '2025-12-24 01:58:13');

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `messages`
--

DROP TABLE IF EXISTS `messages`;
CREATE TABLE IF NOT EXISTS `messages` (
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
) ENGINE=InnoDB AUTO_INCREMENT=8 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Đang đổ dữ liệu cho bảng `messages`
--

INSERT INTO `messages` (`id`, `from_user_id`, `to_user_id`, `message`, `is_read`, `product_id`, `created_at`) VALUES
(1, 20, 10, 'hi', 0, NULL, '2025-12-12 06:15:52'),
(2, 20, 10, 'hi', 0, NULL, '2025-12-12 06:19:00'),
(3, 20, 10, 'hi', 0, NULL, '2025-12-12 06:25:40'),
(4, 20, 10, 'hi', 0, NULL, '2025-12-14 06:50:56'),
(5, 20, 10, 'hi', 0, NULL, '2025-12-19 07:30:36'),
(6, 26, 10, 'hi', 0, NULL, '2025-12-19 08:39:25'),
(7, 26, 10, 'hi', 0, NULL, '2025-12-19 08:43:34');

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `notifications`
--

DROP TABLE IF EXISTS `notifications`;
CREATE TABLE IF NOT EXISTS `notifications` (
  `id` int UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` int UNSIGNED NOT NULL,
  `type` enum('order','review') NOT NULL,
  `title` varchar(255) NOT NULL,
  `message` text NOT NULL,
  `related_id` int UNSIGNED DEFAULT NULL,
  `is_read` tinyint(1) DEFAULT '0',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `user_id` (`user_id`),
  KEY `is_read` (`is_read`),
  KEY `type` (`type`),
  KEY `created_at` (`created_at`)
) ENGINE=InnoDB AUTO_INCREMENT=37 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Đang đổ dữ liệu cho bảng `notifications`
--

INSERT INTO `notifications` (`id`, `user_id`, `type`, `title`, `message`, `related_id`, `is_read`, `created_at`) VALUES
(1, 20, 'order', 'Đơn hàng đã được xác nhận', 'Đơn hàng \"Durin\" của bạn đã được xác nhận. Vui lòng kiểm tra trong phần đơn hàng của tôi.', 17, 1, '2025-12-17 00:13:06'),
(2, 20, 'order', 'Đơn hàng đã được xác nhận', 'Đơn hàng \"Alice\" của bạn đã được xác nhận. Vui lòng kiểm tra trong phần đơn hàng của tôi.', 18, 1, '2025-12-17 00:15:33'),
(3, 20, 'order', 'Đơn hàng đã được xác nhận', 'Đơn hàng \"Alice\" của bạn đã được xác nhận. Vui lòng kiểm tra trong phần đơn hàng của tôi.', 18, 1, '2025-12-17 00:18:29'),
(4, 20, 'order', 'Biến động số dư', 'Đã trừ 1.740.000đ từ tài khoản để thanh toán đơn thuê \"The Herta\". Số dư còn lại: 8.260.000đ.', 20, 1, '2025-12-21 16:51:17'),
(5, 20, 'order', 'Biến động số dư', 'Đã hủy đơn hàng \"The Herta\". Đã hoàn lại 1.640.000đ (GTD + tiền thuê). Trừ cọc 100.000đ. Số dư hiện tại: 9.900.000đ.', 20, 1, '2025-12-21 17:05:16'),
(6, 20, 'order', 'Biến động số dư', 'Đã trừ 1.042.500đ từ tài khoản để thanh toán đơn thuê \"Durin\". Số dư còn lại: 8.857.500đ.', 21, 1, '2025-12-21 17:06:10'),
(7, 10, 'order', 'Đơn hàng mới', 'Có đơn thuê mới cho sản phẩm \"Durin\" từ khách hàng Lieu Nhu Yen. Mã đơn: #21', 21, 0, '2025-12-21 17:06:10'),
(8, 13, 'order', 'Đơn hàng mới', 'Có đơn thuê mới cho sản phẩm \"Durin\" từ khách hàng Lieu Nhu Yen. Mã đơn: #21', 21, 0, '2025-12-21 17:06:10'),
(9, 19, 'order', 'Đơn hàng mới', 'Có đơn thuê mới cho sản phẩm \"Durin\" từ khách hàng Lieu Nhu Yen. Mã đơn: #21', 21, 0, '2025-12-21 17:06:10'),
(10, 25, 'order', 'Biến động số dư', 'Đã trừ 1.042.500đ từ tài khoản để thanh toán đơn thuê \"Durin\". Số dư còn lại: 8.957.500đ.', 22, 0, '2025-12-21 17:16:24'),
(11, 10, 'order', 'Đơn hàng mới', 'Có đơn thuê mới cho sản phẩm \"Durin\" từ khách hàng poi. Mã đơn: #22', 22, 0, '2025-12-21 17:16:24'),
(12, 13, 'order', 'Đơn hàng mới', 'Có đơn thuê mới cho sản phẩm \"Durin\" từ khách hàng poi. Mã đơn: #22', 22, 0, '2025-12-21 17:16:24'),
(13, 19, 'order', 'Đơn hàng mới', 'Có đơn thuê mới cho sản phẩm \"Durin\" từ khách hàng poi. Mã đơn: #22', 22, 0, '2025-12-21 17:16:24'),
(14, 25, 'order', 'Biến động số dư', 'Đã hủy đơn hàng \"Durin\". Đã hoàn lại 942.500đ (GTD + tiền thuê). Trừ cọc 100.000đ. Số dư hiện tại: 9.900.000đ.', 22, 1, '2025-12-21 17:18:15'),
(15, 20, 'order', 'Đơn hàng đã được xác nhận', 'Đơn hàng \"Durin\" của bạn đã được xác nhận. Vui lòng kiểm tra trong phần đơn thuê của tôi.', 21, 0, '2025-12-21 17:23:36'),
(16, 20, 'order', 'Tiến trình đơn hàng', 'Đơn hàng \"Durin\" của bạn đã được đánh dấu là đã giao hàng.', 21, 0, '2025-12-21 17:26:14'),
(17, 20, 'order', 'Tiến trình đơn hàng', 'Đơn hàng \"Durin\" của bạn đã được hoàn thành.', 21, 0, '2025-12-21 17:26:18'),
(18, 20, 'order', 'Biến động số dư', 'Đã hoàn lại 900.000đ vào tài khoản do hoàn thành đơn hàng \"Durin\" (GTD + cọc slot). Số dư hiện tại: 9.757.500đ.', 21, 1, '2025-12-21 17:26:18'),
(19, 20, 'review', 'Trả lời đánh giá', 'Đánh giá của bạn về sản phẩm \"Durin\" đã được trả lời. Nhấn vào để xem chi tiết.', 32, 1, '2025-12-22 04:17:00'),
(20, 20, 'order', 'Biến động số dư', 'Đã trừ 1.540.000đ từ tài khoản để thanh toán đơn thuê \"Columbina\". Số dư còn lại: 8.217.500đ.', 23, 1, '2025-12-22 06:43:52'),
(21, 10, 'order', 'Đơn hàng mới', 'Có đơn thuê mới cho sản phẩm \"Columbina\" từ khách hàng Lieu Nhu Yen. Mã đơn: #23', 23, 0, '2025-12-22 06:43:52'),
(22, 13, 'order', 'Đơn hàng mới', 'Có đơn thuê mới cho sản phẩm \"Columbina\" từ khách hàng Lieu Nhu Yen. Mã đơn: #23', 23, 0, '2025-12-22 06:43:52'),
(23, 19, 'order', 'Đơn hàng mới', 'Có đơn thuê mới cho sản phẩm \"Columbina\" từ khách hàng Lieu Nhu Yen. Mã đơn: #23', 23, 0, '2025-12-22 06:43:52'),
(24, 20, 'order', 'Biến động số dư', 'Đã hủy đơn hàng \"Columbina\". Đã hoàn lại 1.440.000đ (GTD + tiền thuê). Trừ cọc 100.000đ. Số dư hiện tại: 9.657.500đ.', 23, 1, '2025-12-22 06:45:01'),
(25, 20, 'order', 'Biến động số dư', 'Đã trừ 940.000đ từ tài khoản để thanh toán đơn thuê \"Yae Miko\". Số dư còn lại: 8.717.500đ.', 24, 0, '2025-12-24 01:04:24'),
(26, 10, 'order', 'Đơn hàng mới', 'Có đơn thuê mới cho sản phẩm \"Yae Miko\" từ khách hàng Lieu Nhu Yen. Mã đơn: #24', 24, 0, '2025-12-24 01:04:24'),
(27, 13, 'order', 'Đơn hàng mới', 'Có đơn thuê mới cho sản phẩm \"Yae Miko\" từ khách hàng Lieu Nhu Yen. Mã đơn: #24', 24, 0, '2025-12-24 01:04:24'),
(28, 19, 'order', 'Đơn hàng mới', 'Có đơn thuê mới cho sản phẩm \"Yae Miko\" từ khách hàng Lieu Nhu Yen. Mã đơn: #24', 24, 0, '2025-12-24 01:04:24'),
(29, 20, 'order', 'Đơn hàng đã được xác nhận', 'Đơn hàng \"Yae Miko\" của bạn đã được xác nhận. Vui lòng kiểm tra trong phần đơn thuê của tôi.', 24, 0, '2025-12-24 01:06:21'),
(30, 20, 'order', 'Tiến trình đơn hàng', 'Đơn hàng \"Yae Miko\" của bạn đã được đánh dấu là đã giao hàng.', 24, 0, '2025-12-24 01:06:29'),
(31, 20, 'order', 'Tiến trình đơn hàng', 'Đơn hàng \"Yae Miko\" của bạn đã được hoàn thành.', 24, 1, '2025-12-24 01:06:34'),
(32, 20, 'order', 'Biến động số dư', 'Đã hoàn lại 700.000đ vào tài khoản do hoàn thành đơn hàng \"Yae Miko\" (GTD + cọc slot). Số dư hiện tại: 9.417.500đ.', 24, 0, '2025-12-24 01:06:34'),
(33, 20, 'order', 'Biến động số dư', 'Đã trừ 850.000đ từ tài khoản để thanh toán đơn thuê \"Jett\". Số dư còn lại: 8.567.500đ.', 25, 1, '2025-12-24 01:55:39'),
(34, 10, 'order', 'Đơn hàng mới', 'Có đơn thuê mới cho sản phẩm \"Jett\" từ khách hàng Lieu Nhu Yen. Mã đơn: #25', 25, 0, '2025-12-24 01:55:39'),
(35, 13, 'order', 'Đơn hàng mới', 'Có đơn thuê mới cho sản phẩm \"Jett\" từ khách hàng Lieu Nhu Yen. Mã đơn: #25', 25, 0, '2025-12-24 01:55:39'),
(36, 19, 'order', 'Đơn hàng mới', 'Có đơn thuê mới cho sản phẩm \"Jett\" từ khách hàng Lieu Nhu Yen. Mã đơn: #25', 25, 0, '2025-12-24 01:55:39');

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `orders`
--

DROP TABLE IF EXISTS `orders`;
CREATE TABLE IF NOT EXISTS `orders` (
  `id` int NOT NULL AUTO_INCREMENT,
  `user_id` int UNSIGNED NOT NULL,
  `confirmed_by` int UNSIGNED DEFAULT NULL,
  `product_id` int UNSIGNED DEFAULT NULL,
  `product_name` varchar(200) DEFAULT NULL,
  `email` varchar(255) DEFAULT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `fullname` varchar(255) DEFAULT NULL,
  `address` varchar(255) DEFAULT NULL,
  `pickup_date` date DEFAULT NULL,
  `return_date` date DEFAULT NULL,
  `pickup_time` varchar(50) DEFAULT NULL,
  `pickup_method` varchar(100) DEFAULT NULL,
  `rental_type` varchar(50) DEFAULT NULL,
  `payment_method` varchar(50) DEFAULT NULL,
  `total` decimal(10,2) DEFAULT '0.00',
  `pay_now` decimal(10,2) DEFAULT '0.00',
  `gtd` decimal(10,2) DEFAULT '0.00',
  `deposit` decimal(10,2) DEFAULT '0.00',
  `rental_fee` decimal(10,2) DEFAULT '0.00',
  `total_amount` decimal(10,2) DEFAULT '0.00',
  `refund_amount` decimal(10,2) DEFAULT '0.00',
  `current_payment` decimal(10,2) DEFAULT '0.00',
  `lay_date` date DEFAULT NULL,
  `tra_date` date DEFAULT NULL,
  `refunded` tinyint(1) DEFAULT '0',
  `status` enum('pending','confirmed','shipped','completed','cancelled') DEFAULT 'pending',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `user_id` (`user_id`),
  KEY `idx_confirmed_by` (`confirmed_by`),
  KEY `idx_product_id` (`product_id`)
) ENGINE=InnoDB AUTO_INCREMENT=26 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Đang đổ dữ liệu cho bảng `orders`
--

INSERT INTO `orders` (`id`, `user_id`, `confirmed_by`, `product_id`, `product_name`, `email`, `phone`, `fullname`, `address`, `pickup_date`, `return_date`, `pickup_time`, `pickup_method`, `rental_type`, `payment_method`, `total`, `pay_now`, `gtd`, `deposit`, `rental_fee`, `total_amount`, `refund_amount`, `current_payment`, `lay_date`, `tra_date`, `refunded`, `status`, `created_at`) VALUES
(5, 20, 19, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 1300000.00, 1300000.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, NULL, NULL, 1, 'completed', '2025-12-11 18:37:55'),
(6, 20, 19, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 980000.00, 980000.00, 600000.00, 100000.00, 0.00, 0.00, 0.00, 0.00, NULL, NULL, 1, 'completed', '2025-12-12 05:05:25'),
(7, 20, 19, 33, 'Sandrone', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 980000.00, 980000.00, 600000.00, 100000.00, 0.00, 0.00, 0.00, 0.00, NULL, NULL, 1, 'completed', '2025-12-12 05:36:59'),
(8, 20, NULL, 33, 'Sandrone', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 980000.00, 980000.00, 600000.00, 100000.00, 0.00, 0.00, 0.00, 0.00, NULL, NULL, 0, 'cancelled', '2025-12-13 11:46:59'),
(9, 20, 19, 16, 'Gwen ver tết', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 1300000.00, 1300000.00, 700000.00, 100000.00, 0.00, 0.00, 0.00, 0.00, NULL, NULL, 1, 'completed', '2025-12-13 11:50:46'),
(10, 20, 19, 33, 'Sandrone', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 980000.00, 100000.00, 600000.00, 100000.00, 0.00, 0.00, 0.00, 0.00, NULL, NULL, 1, 'completed', '2025-12-13 14:40:32'),
(11, 23, NULL, 33, 'Sandrone', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 980000.00, 980000.00, 600000.00, 100000.00, 0.00, 0.00, 0.00, 0.00, NULL, NULL, 0, 'cancelled', '2025-12-13 14:47:25'),
(12, 20, 19, 33, 'Sandrone', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 860000.00, 860000.00, 600000.00, 100000.00, 0.00, 0.00, 0.00, 0.00, NULL, NULL, 1, 'completed', '2025-12-13 14:56:33'),
(13, 20, 19, 17, 'Ahri', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 870000.00, 870000.00, 500000.00, 100000.00, 0.00, 0.00, 0.00, 0.00, NULL, NULL, 0, 'cancelled', '2025-12-14 07:43:33'),
(14, 20, 19, 22, 'The Herta', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 1900000.00, 1900000.00, 1400000.00, 100000.00, 0.00, 0.00, 0.00, 0.00, NULL, NULL, 0, 'cancelled', '2025-12-14 08:05:10'),
(15, 20, 19, 15, 'Citlali', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 1218500.00, 1218500.00, 700000.00, 100000.00, 0.00, 0.00, 0.00, 0.00, NULL, NULL, 1, 'completed', '2025-12-15 03:35:50'),
(16, 20, 19, 33, 'Sandrone', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 980000.00, 980000.00, 600000.00, 100000.00, 0.00, 0.00, 0.00, 0.00, NULL, NULL, 1, 'completed', '2025-12-16 22:36:56'),
(17, 20, 19, 32, 'Durin', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 1042500.00, 1042500.00, 800000.00, 100000.00, 0.00, 0.00, 0.00, 0.00, NULL, NULL, 0, 'cancelled', '2025-12-17 00:12:32'),
(18, 20, 19, 31, 'Alice', 'dtthuyyduongg@gmail.com', '0123456789', 'miu miu', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 850000.00, 850000.00, 600000.00, 100000.00, 0.00, 0.00, 0.00, 0.00, NULL, NULL, 0, 'cancelled', '2025-12-17 00:14:59'),
(19, 20, 19, 31, 'Alice', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 1000000.00, 1000000.00, 600000.00, 100000.00, 0.00, 0.00, 0.00, 0.00, '2025-12-19', '2025-12-21', 1, 'completed', '2025-12-17 04:18:19'),
(20, 20, NULL, 22, 'The Herta', 'dtthuyyduongg004@gmail.com', '01234567891', 'Lieu Nhu Yen', 'phuong 6, Quận 8', '2025-12-24', '2025-12-25', '11:00', 'Tại cửa hàng', 'test', '0', 0.00, 0.00, 1400000.00, 100000.00, 240000.00, 1740000.00, 1640000.00, 1740000.00, NULL, NULL, 0, 'cancelled', '2025-12-21 16:51:17'),
(21, 20, 19, 32, 'Durin', 'dtthuyyduongg004@gmail.com', '01234567891', 'Lieu Nhu Yen', 'phuong 6, Quận 8', '2025-12-25', '2025-12-26', '15:08', 'Tại cửa hàng', 'test', '0', 0.00, 0.00, 800000.00, 100000.00, 142500.00, 1042500.00, 900000.00, 1042500.00, NULL, NULL, 1, 'completed', '2025-12-21 17:06:10'),
(22, 25, NULL, 32, 'Durin', 'poi@gmail.com', '01234567891', 'poi', 'tên lửa, Quận Bình Tân', '2025-12-24', '2025-12-25', '15:20', 'Giao hàng tận nơi', 'test', '0', 0.00, 0.00, 800000.00, 100000.00, 142500.00, 1042500.00, 942500.00, 1042500.00, NULL, NULL, 0, 'cancelled', '2025-12-21 17:16:24'),
(23, 20, NULL, 13, 'Columbina', 'dtthuyyduongg004@gmail.com', '01234567891', 'Lieu Nhu Yen', 'phuong 6, Quận 8', '2025-12-26', '2025-12-27', '', 'Giao hàng tận nơi', 'test', '0', 0.00, 0.00, 1200000.00, 100000.00, 240000.00, 1540000.00, 1440000.00, 1540000.00, NULL, NULL, 0, 'cancelled', '2025-12-22 06:43:52'),
(24, 20, 19, 30, 'Yae Miko', 'dtthuyyduongg004@gmail.com', '01234567891', 'Lieu Nhu Yen', 'phuong 6, Quận 8', '2025-12-28', '2025-12-29', '10:04', 'Tại cửa hàng', 'fest', '0', 0.00, 0.00, 600000.00, 100000.00, 240000.00, 940000.00, 700000.00, 940000.00, NULL, NULL, 1, 'completed', '2025-12-24 01:04:24'),
(25, 20, NULL, 28, 'Jett', 'dtthuyyduongg004@gmail.com', '01234567891', 'Lieu Nhu Yen', 'phuong 6, Quận 8', '2025-12-29', '2025-12-30', '09:54', 'Tại cửa hàng', 'test', '0', 0.00, 0.00, 600000.00, 100000.00, 150000.00, 850000.00, 700000.00, 850000.00, NULL, NULL, 0, 'pending', '2025-12-24 01:55:39');

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `products`
--

DROP TABLE IF EXISTS `products`;
CREATE TABLE IF NOT EXISTS `products` (
  `id` int UNSIGNED NOT NULL AUTO_INCREMENT,
  `category` varchar(120) DEFAULT NULL,
  `name` varchar(200) NOT NULL,
  `price` decimal(12,2) DEFAULT '0.00',
  `test` varchar(200) DEFAULT NULL,
  `fest` varchar(200) DEFAULT NULL,
  `shoot` varchar(200) DEFAULT NULL,
  `gtd` varchar(200) DEFAULT NULL,
  `discount` decimal(8,2) DEFAULT '0.00',
  `description` text,
  `cover_image` varchar(255) DEFAULT NULL,
  `image` varchar(255) DEFAULT NULL,
  `images` json DEFAULT NULL,
  `stock` int DEFAULT '0',
  `is_active` tinyint(1) DEFAULT '1',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_products_name` (`name`),
  KEY `idx_category` (`category`)
) ENGINE=InnoDB AUTO_INCREMENT=59 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Đang đổ dữ liệu cho bảng `products`
--

INSERT INTO `products` (`id`, `category`, `name`, `price`, `test`, `fest`, `shoot`, `gtd`, `discount`, `description`, `cover_image`, `image`, `images`, `stock`, `is_active`, `created_at`, `updated_at`) VALUES
(13, 'Genshin Impact', 'Columbina', 0.00, '300000', '600000', '600000', '1200000', 20.00, '- Brand custom: Ci Yuan Yi\r\n- Brand wig: Delu\r\n- Size: M - L\r\n- Giày: 37-38\r\n- Gồm: custom, phụ kiện, giày, wig', 'uploads/cover_1765443600_af8d0074.jpg', 'uploads/p_1765443600_0_e1dc46fb.jpg', '[\"uploads/p_1765443600_0_e1dc46fb.jpg\", \"uploads/p_1765443600_1_6f8bc203.jpg\", \"uploads/p_1765443600_2_f6768eab.jpg\", \"uploads/p_1765443600_3_586b70ee.jpg\", \"uploads/p_1765443600_4_fcc92a64.jpg\", \"uploads/p_1765443600_5_23e2ebc1.jpg\", \"uploads/p_1765443600_6_8282e264.jpg\", \"uploads/p_1765443600_7_984cea97.jpg\", \"uploads/p_1765443600_8_ed7f38cf.jpg\"]', 0, 1, '2025-12-11 09:00:00', '2025-12-11 09:00:00'),
(14, 'Genshin Impact', 'Wanderer', 0.00, '200000', '600000', '600000', '800000', 0.00, 'Brand custom: Ci Yuan Yi\r\nBrand wig: Delu\r\nSize: M - L\r\nGiày: 37-38\r\nGồm: custom, phụ kiện, giày, wig', 'uploads/cover_1765444040_0ff1bfff.jpg', 'uploads/p_1765444040_0_0c388a9a.jpg', '[\"uploads/p_1765444040_0_0c388a9a.jpg\", \"uploads/p_1765444040_1_86d556ce.jpg\", \"uploads/p_1765444040_2_11c6fa94.jpg\", \"uploads/p_1765444040_3_7e1f0726.jpg\", \"uploads/p_1765444040_4_bbd41c06.jpg\", \"uploads/p_1765444040_5_b4d39013.jpg\", \"uploads/p_1765444040_6_0fb7b52e.jpg\", \"uploads/p_1765444040_7_a9a566b4.jpg\", \"uploads/p_1765444040_8_c8943218.jpg\", \"uploads/p_1765444040_9_1395a4b6.jpg\", \"uploads/p_1765444040_10_e0e9cace.jpg\", \"uploads/p_1765444040_11_bbabfefc.jpg\"]', 0, 1, '2025-12-11 09:07:20', '2025-12-11 09:07:20'),
(15, 'Genshin Impact', 'Citlali', 0.00, '200000', '450000', '500000', '700000', 7.00, 'Brand custom: Ci Yuan Yi\r\nBrand wig: Delu\r\nSize: M - L\r\nGiày: 37-38\r\nGồm: custom, phụ kiện, giày, wig', 'uploads/cover_1765444532_b95fa743.jpg', 'uploads/p_1765444532_0_73443b77.jpg', '[\"uploads/p_1765444532_0_73443b77.jpg\", \"uploads/p_1765444532_1_eb1ece9a.jpg\", \"uploads/p_1765444532_2_99f3b5e1.jpg\", \"uploads/p_1765444532_3_9831318e.jpg\", \"uploads/p_1765444532_4_608f3deb.jpg\", \"uploads/p_1765444532_5_231b3049.jpg\", \"uploads/p_1765444532_6_52ee9da1.jpg\", \"uploads/p_1765444532_7_020595e5.jpg\", \"uploads/p_1765444532_8_d172c326.jpg\", \"uploads/p_1765444532_9_71804abc.jpg\", \"uploads/p_1765444532_10_26acdc17.jpg\"]', 0, 1, '2025-12-11 09:15:32', '2025-12-11 09:15:32'),
(16, 'League of Legends', 'Gwen ver tết', 0.00, '300000', '500000', '500000', '700000', 0.00, 'Brand custom: Ci Yuan Yi\r\nBrand wig: Delu\r\nSize: M - L\r\nGiày: 37-38\r\nGồm: custom, phụ kiện, giày, wig', 'uploads/cover_1765445564_5d3c8482.jpg', 'uploads/p_1765445564_0_f657104e.jpg', '[\"uploads/p_1765445564_0_f657104e.jpg\", \"uploads/p_1765445564_1_174ae42a.jpg\", \"uploads/p_1765445564_2_6f2fb555.jpg\", \"uploads/p_1765445564_3_a5ac3a30.jpg\", \"uploads/p_1765445564_4_d454257f.jpg\", \"uploads/p_1765445564_5_4b9585af.jpg\", \"uploads/p_1765445564_6_0b032089.jpg\", \"uploads/p_1765445564_7_75e90fe9.jpg\", \"uploads/p_1765445564_8_dbfcdc54.jpg\", \"uploads/p_1765445564_9_bdcd1e0a.jpg\", \"uploads/p_1765445564_10_0738467f.jpg\", \"uploads/p_1765445564_11_f6e10b1e.jpg\", \"uploads/p_1765445564_12_4d891918.jpg\"]', 0, 1, '2025-12-11 09:32:44', '2025-12-11 09:32:44'),
(17, 'League of Legends', 'Ahri', 0.00, '150000', '300000', '300000', '500000', 10.00, 'Brand custom: Ci Yuan Yi\r\nBrand wig: Delu\r\nSize: M - L\r\nGiày: 37-38\r\nGồm: custom, phụ kiện, giày, wig', 'uploads/cover_1765446081_ca407464.jpg', 'uploads/p_1765446081_0_e163fcfd.jpg', '[\"uploads/p_1765446081_0_e163fcfd.jpg\", \"uploads/p_1765446081_1_24d9b169.jpg\", \"uploads/p_1765446081_2_ec4ee697.jpg\", \"uploads/p_1765446081_3_d15bc11d.jpg\", \"uploads/p_1765446081_4_e2ab2c72.jpg\", \"uploads/p_1765446081_5_188b7795.jpg\", \"uploads/p_1765446081_6_23172231.jpg\"]', 0, 1, '2025-12-11 09:41:21', '2025-12-11 09:41:21'),
(19, 'HSR', 'Aglaea', 0.00, '300000', '500000', '500000', '1400000', 0.00, 'Brand custom: Ci Yuan Yi\r\nBrand wig: Delu\r\nSize: M - L\r\nGiày: 37-38\r\nGồm: custom, phụ kiện, giày, wig', 'uploads/cover_1765446949_e9eaa2ed.jpg', 'uploads/p_1765446949_0_12790d32.jpg', '[\"uploads/p_1765446949_0_12790d32.jpg\", \"uploads/p_1765446949_1_13c116bf.jpg\", \"uploads/p_1765446949_2_44a86cfa.jpg\", \"uploads/p_1765446949_3_25f9f8a3.jpg\", \"uploads/p_1765446949_4_b0a25ea2.jpg\", \"uploads/p_1765446949_5_7a1412ac.jpg\", \"uploads/p_1765446949_6_93fb9a2b.jpg\", \"uploads/p_1765446949_7_c68b0b90.jpg\", \"uploads/p_1765446949_8_82c96137.jpg\", \"uploads/p_1765446949_9_39608379.jpg\", \"uploads/p_1765446949_10_e21dad7b.jpg\", \"uploads/p_1765446949_11_3c04c115.jpg\", \"uploads/p_1765446949_12_0d0583a1.jpg\"]', 0, 1, '2025-12-11 09:55:49', '2025-12-11 09:55:49'),
(22, 'HSR', 'The Herta', 0.00, '300000', '500000', '500000', '1400000', 20.00, 'Brand custom: Ci Yuan Yi\r\nBrand wig: Delu\r\nSize: M - L\r\nGiày: 37-38\r\nGồm: custom, phụ kiện, giày, wig', 'uploads/cover_1765469257_0f66e854.jpg', 'uploads/p_1765469257_0_29d29174.jpg', '[\"uploads/p_1765469257_0_29d29174.jpg\", \"uploads/p_1765469257_1_b58a5293.jpg\", \"uploads/p_1765469257_2_740ece6d.jpg\", \"uploads/p_1765469257_3_65a58fce.jpg\", \"uploads/p_1765469257_4_b7feaa6c.jpg\", \"uploads/p_1765469257_5_8880957f.jpg\", \"uploads/p_1765469257_6_a848fe13.jpg\", \"uploads/p_1765469257_7_14fc8672.jpg\", \"uploads/p_1765469257_8_995c6377.jpg\"]', 0, 1, '2025-12-11 16:07:37', '2025-12-11 16:07:37'),
(23, 'Liên quân', 'Sinestrea wave', 0.00, '120000', '300000', '300000', '600000', 20.00, 'Brand custom: Ci Yuan Yi\r\nBrand wig: Delu\r\nSize: M - L\r\nGiày: 37-38\r\nGồm: custom, phụ kiện, giày, wig', 'uploads/cover_1765469469_64ce0b42.jpg', 'uploads/p_1765469469_0_f6c10afa.jpg', '[\"uploads/p_1765469469_0_f6c10afa.jpg\", \"uploads/p_1765469469_1_9f344a09.jpg\", \"uploads/p_1765469469_2_02c10e1a.jpg\"]', 0, 1, '2025-12-11 16:11:09', '2025-12-11 16:11:09'),
(24, 'Váy tiệc', 'Đàm lụa', 0.00, '100000', '200000', '20000', '250000', 0.00, '', 'uploads/cover_1765469575_1a075849.jpg', 'uploads/p_1765469575_0_6a151218.jpg', '[\"uploads/p_1765469575_0_6a151218.jpg\", \"uploads/p_1765469575_1_8492eb64.jpg\"]', 0, 1, '2025-12-11 16:12:55', '2025-12-11 16:12:55'),
(25, 'Nhật bình', 'Nhật bình nữ', 0.00, '200000', '300000', '300000', '600000', 0.00, 'vải gấm', 'uploads/cover_1765469711_7dc3352c.jpg', '', '[]', 0, 1, '2025-12-11 16:15:11', '2025-12-11 16:15:11'),
(26, 'Áo tất', 'Áo tất ngủ thân', 0.00, '150000', '300000', '300000', '600000', 0.00, '', 'uploads/cover_1765469777_eda12d1f.jpg', 'uploads/p_1765469777_0_d6387777.jpg', '[\"uploads/p_1765469777_0_d6387777.jpg\"]', 0, 1, '2025-12-11 16:16:17', '2025-12-11 16:16:17'),
(27, 'Áo dài', 'Áo dài cách tân', 0.00, '150000', '300000', '300000', '600000', 0.00, '', 'uploads/cover_1765469879_6bfa2ec6.jpg', 'uploads/p_1765469879_0_8bd8db22.jpg', '[\"uploads/p_1765469879_0_8bd8db22.jpg\", \"uploads/p_1765469879_1_d02d7f06.jpg\"]', 0, 1, '2025-12-11 16:17:59', '2025-12-11 16:17:59'),
(28, 'Valorant', 'Jett', 0.00, '150000', '300000', '300000', '600000', 0.00, 'Brand custom: Ci Yuan Yi\r\nBrand wig: Delu\r\nSize: M - L\r\nGiày: 37-38\r\nGồm: custom, phụ kiện, giày, wig', 'uploads/cover_1765469938_60c48d91.jpg', 'uploads/p_1765469938_0_f84f3bc8.jpg', '[\"uploads/p_1765469938_0_f84f3bc8.jpg\", \"uploads/p_1765469938_1_24763b05.jpg\", \"uploads/p_1765469938_2_21440bff.jpg\", \"uploads/p_1765469938_3_db1992c9.jpg\"]', 0, 1, '2025-12-11 16:18:58', '2025-12-11 16:18:58'),
(29, 'Valorant', 'Sage', 0.00, '150000', '300000', '300000', '600000', 20.00, 'Brand custom: Ci Yuan Yi\r\nBrand wig: Delu\r\nSize: M - L\r\nGiày: 37-38\r\nGồm: custom, phụ kiện, giày, wig', 'uploads/cover_1765469997_8150aa7d.jpg', 'uploads/p_1765469997_0_700f0de6.jpg', '[\"uploads/p_1765469997_0_700f0de6.jpg\", \"uploads/p_1765469997_1_2c8ce265.jpg\", \"uploads/p_1765469997_2_ec984a4a.jpg\", \"uploads/p_1765469997_3_3bdf26ed.jpg\", \"uploads/p_1765469997_4_d7bdf279.jpg\", \"uploads/p_1765469997_5_08b58071.jpg\", \"uploads/p_1765469997_6_07e49288.jpg\", \"uploads/p_1765469997_7_9ae0b819.jpg\", \"uploads/p_1765469997_8_3fe3b664.jpg\"]', 0, 1, '2025-12-11 16:19:57', '2025-12-11 16:19:57'),
(30, 'Genshin Impact', 'Yae Miko', 0.00, '150000', '300000', '300000', '600000', 20.00, 'Brand custom: Ci Yuan Yi\r\nBrand wig: Delu\r\nSize: M - L\r\nGiày: 37-38\r\nGồm: custom, phụ kiện, giày, wig', 'uploads/cover_1765470731_919bc0e6.jpg', 'uploads/p_1765470731_0_51cc96e7.jpg', '[\"uploads/p_1765470731_0_51cc96e7.jpg\"]', 0, 1, '2025-12-11 16:32:11', '2025-12-11 16:32:11'),
(31, 'Genshin Impact', 'Alice', 0.00, '150000', '300000', '300000', '600000', 0.00, 'Brand custom: Ci Yuan Yi\r\nBrand wig: Delu\r\nSize: M - L\r\nGiày: 37-38\r\nGồm: custom, phụ kiện, giày, wig', 'uploads/cover_1765470781_f3d242dc.jpg', 'uploads/p_1765470781_0_beb31f4c.jpg', '[\"uploads/p_1765470781_0_beb31f4c.jpg\", \"uploads/p_1765470781_1_63f6b279.jpg\"]', 0, 1, '2025-12-11 16:33:01', '2025-12-11 16:42:59'),
(32, 'Genshin Impact', 'Durin', 0.00, '150000', '300000', '300000', '800000', 5.00, 'Brand custom: Ci Yuan Yi\r\nBrand wig: Delu\r\nSize: M - L\r\nGiày: 37-38\r\nGồm: custom, phụ kiện, giày, wig', 'uploads/cover_1765470835_18a9452a.jpg', 'uploads/p_1765470835_0_4892a09d.jpg', '[\"uploads/p_1765470835_0_4892a09d.jpg\", \"uploads/p_1765470835_1_ad1acf74.jpg\", \"uploads/p_1765470835_2_6ec038e9.jpg\"]', 0, 1, '2025-12-11 16:33:55', '2025-12-11 16:33:55');

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `reviews`
--

DROP TABLE IF EXISTS `reviews`;
CREATE TABLE IF NOT EXISTS `reviews` (
  `id` int UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` int UNSIGNED NOT NULL,
  `order_id` int NOT NULL,
  `rating` tinyint UNSIGNED NOT NULL,
  `content` text NOT NULL,
  `images` json DEFAULT NULL,
  `staff_response` text,
  `staff_response_by` int UNSIGNED DEFAULT NULL,
  `staff_response_at` timestamp NULL DEFAULT NULL,
  `response_text` text,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `user_id` (`user_id`),
  KEY `order_id` (`order_id`),
  KEY `staff_response_by` (`staff_response_by`)
) ENGINE=InnoDB AUTO_INCREMENT=8 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Đang đổ dữ liệu cho bảng `reviews`
--

INSERT INTO `reviews` (`id`, `user_id`, `order_id`, `rating`, `content`, `images`, `staff_response`, `staff_response_by`, `staff_response_at`, `response_text`, `created_at`) VALUES
(1, 20, 6, 4, 'haha', '[]', NULL, NULL, NULL, NULL, '2025-12-12 05:24:35'),
(2, 20, 7, 5, 'asdgn', '[]', NULL, NULL, NULL, NULL, '2025-12-12 05:37:58'),
(3, 20, 15, 5, 'do dep, thom, xinh', '[\"uploads/feedback/feedback_1765769868_0_3658b699.jpg\"]', NULL, NULL, NULL, NULL, '2025-12-15 03:37:48'),
(4, 20, 16, 5, 'dep', '[]', 'cảm ơn bạn đã ủng hộ', 19, '2025-12-16 23:35:40', NULL, '2025-12-16 22:39:11'),
(5, 20, 19, 5, 'nice', '[]', NULL, NULL, NULL, 'okii', '2025-12-17 04:23:34'),
(6, 20, 21, 5, 'đồ siêu xinh', '[\"uploads/feedback/feedback_1766338101_20_69482e358d0b6.jpg\"]', NULL, NULL, NULL, 'hi', '2025-12-21 17:28:21'),
(7, 20, 24, 5, 'nice', NULL, NULL, NULL, NULL, NULL, '2025-12-24 01:08:07');

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `users`
--

DROP TABLE IF EXISTS `users`;
CREATE TABLE IF NOT EXISTS `users` (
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
) ENGINE=InnoDB AUTO_INCREMENT=28 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Đang đổ dữ liệu cho bảng `users`
--

INSERT INTO `users` (`id`, `fullname`, `email`, `role`, `phone`, `balance`, `avatar`, `city`, `district`, `ward`, `password`, `created_at`, `updated_at`) VALUES
(1, 'he he', 'dtthuyyduongg@gmail.com', 'khach', '01234567891', 0.00, 'uploads/avatar_1_1764604626.jpg', 'hcm', 'quan 8', 'phiong 6', '$2y$10$9YXRq/KWGK7.CemdDHGK/O.aazK7RvONBmPVB3k22T/Jlo0mpkTaq', '2025-11-21 08:27:32', '2025-12-02 22:11:08'),
(3, 'haha', 'c@gmail.com', 'khach', NULL, 0.00, 'uploads/default-avatar.png', NULL, NULL, NULL, '$2y$10$AeecL69WqEHRpShomiCA7.bK9HqOmj1fCRQmNQqekPjufxo5e1dka', '2025-11-28 07:21:45', '2025-12-01 06:12:33'),
(10, 'Duongg', 'macthiendiiduongg@gmail.com', 'admin', NULL, 0.00, 'uploads/default-avatar.png', NULL, NULL, NULL, '$2y$10$HSdtHvx3Bt5MkuAp3nUh7OSNRvRug4dNLhW5jGk6lY0JYbT.y61Ay', '2025-12-02 18:45:09', '2025-12-02 18:45:09'),
(13, 'Yane ZuRii', 'duowzuro@gmail.com', 'nhanvien', NULL, 0.00, 'uploads/default-avatar.png', NULL, NULL, NULL, '$2y$10$HSdtHvx3Bt5MkuAp3nUh7OSNRvRug4dNLhW5jGk6lY0JYbT.y61Ay', '2025-12-02 18:50:20', '2025-12-02 18:50:20'),
(15, 'he he', 'e@gmail.com', 'khach', NULL, 0.00, 'uploads/default-avatar.png', NULL, NULL, NULL, '$2y$10$jVrNORp3wlyIxRb5ODhBFeExHAqBL1TG3xcWYJ7df0s4CYL3CImym', '2025-12-02 21:45:59', '2025-12-02 21:45:59'),
(16, 'abc', 'abc@gmail.com', 'khach', NULL, 0.00, 'uploads/default-avatar.png', NULL, NULL, NULL, '$2y$10$NRO9G8T4QcmaHXEOMiv.OeeKrG3OxGZ4Meq/5J/dk3fkAYRO6MCm.', '2025-12-02 22:15:08', '2025-12-02 22:15:08'),
(17, 'aa', 'ab@gmail.com', 'khach', NULL, 0.00, 'uploads/default-avatar.png', NULL, NULL, NULL, '$2y$10$aDrRhodRWJit9marhZnuveHH/nsz0ZZxV.EaeuK0tQSZIykIiky6a', '2025-12-10 16:19:46', '2025-12-10 16:19:46'),
(18, 'qwe', 'qwe@gmail.com', 'khach', NULL, 0.00, 'uploads/default-avatar.png', NULL, NULL, NULL, '$2y$10$a.Iom5ARHNitvAjx67NaAeIWi4e6iZUOrncprbWZwqMxOBf5f.hyS', '2025-12-10 16:32:21', '2025-12-10 16:32:32'),
(19, 'asd fgfg', 'asd@gmail.com', 'nhanvien', '01234567891', 0.00, 'uploads/avatar_19_1766248672.jpg', 'hcm', 'quan 8', 'phiong 6', '$2y$10$MnkHWTRLAwLlR4oDmV7FN.9hgMnhri5KB/8mGNXiMqkvGpJVE464K', '2025-12-10 16:34:19', '2025-12-20 16:37:52'),
(20, 'Lieu Nhu Yen', 'dtthuyyduongg004@gmail.com', 'khach', '01234567891', 8567500.00, 'uploads/avatar_20_1765939735.jpg', 'hcm', 'Quận 8', 'phuong 6', '$2y$10$970kVR3sK3Kz7Uh7yjfvY.vIn/3uBOjNiPWAgoykg94W/0VY.62Qu', '2025-12-11 06:00:12', '2025-12-24 01:55:39'),
(21, 'thuy duong', 'thuyduong@gmail.com', 'khach', NULL, 0.00, 'uploads/default-avatar.png', NULL, NULL, NULL, '$2y$10$qMdefZPsAZmQF7vWwHr5Y.Wn24JLF2jJCSO2nrma7Qgubi.XwBAv6', '2025-12-13 14:35:45', '2025-12-13 14:35:59'),
(22, 'thuy duongg', 'tyu@gmail.com', 'khach', '01234567891', 0.00, 'uploads/avatar_22_1765636706.jpg', 'hcm', 'quan 8', 'phiong 6', '$2y$10$UsDZbLUC4eGrlxIPUcWGFuPvo3sqOCMU8XTVr9SAMc7kv6DY5jRn.', '2025-12-13 14:37:59', '2025-12-13 14:38:26'),
(23, 'oo ii', 'oo@gmail.com', 'khach', '01234567891', 2000000.00, 'uploads/avatar_23_1765637159.jpg', 'hcm', 'quan 8', 'phuong 6', '$2y$10$mPjGyBGNCyTUTGyErBOb3.hDhsjkoHBdwGaccC40LO7iCK4C3D6pa', '2025-12-13 14:45:17', '2025-12-14 05:14:07'),
(24, 'ii pp', 'ii@gmail.com', 'khach', '01234567891', 0.00, 'uploads/avatar_24_1765637558.jpg', 'hcm', 'quan 8', 'phuong 6', '$2y$10$bb0Inl1jf1CP8l60dKs.vuh4yXB797wUt6YeaPfwH.VT4SBYFYgTa', '2025-12-13 14:52:13', '2025-12-13 14:52:38'),
(25, 'poi', 'poi@gmail.com', 'khach', '01234567891', 9900000.00, 'uploads/avatar_25_1766337348.jpg', NULL, 'Quận Bình Tân', 'tên lửa', '$2y$10$cjk1GGWuBadTXWzk9ERaGOdvUc0ysHAUqukfkkHbjC5uqOW0xJLNa', '2025-12-17 02:05:17', '2025-12-21 17:18:15'),
(26, 'Lieu Nhu Yen', 'asdd@gmail.com', 'khach', NULL, 0.00, 'uploads/default-avatar.png', NULL, NULL, NULL, '$2y$10$hYxMWtZOAhWeXakrgAQz7OBbvuka8PBgdsan2IyIBZzkHqrWTA1cW', '2025-12-19 08:33:50', '2025-12-19 09:36:29'),
(27, 'ads f', 'rty@gmail.com', 'khach', NULL, 0.00, 'uploads/default-avatar.png', NULL, NULL, NULL, '$2y$10$xoAxgrSTLKpcKGFb0bzKdeIThKRKz3HoqLaFjhETmONH4iOVx3IPm', '2025-12-24 01:52:30', '2025-12-24 01:52:30');

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `work_sessions`
--

DROP TABLE IF EXISTS `work_sessions`;
CREATE TABLE IF NOT EXISTS `work_sessions` (
  `id` int NOT NULL AUTO_INCREMENT,
  `user_id` int UNSIGNED NOT NULL,
  `start_time` datetime NOT NULL,
  `end_time` datetime DEFAULT NULL,
  `duration_seconds` int DEFAULT NULL,
  `date` date DEFAULT NULL,
  `note` text,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `user_id` (`user_id`)
) ENGINE=InnoDB AUTO_INCREMENT=77 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Đang đổ dữ liệu cho bảng `work_sessions`
--

INSERT INTO `work_sessions` (`id`, `user_id`, `start_time`, `end_time`, `duration_seconds`, `date`, `note`, `created_at`) VALUES
(6, 1, '2025-12-02 22:53:54', NULL, NULL, NULL, NULL, '2025-12-02 15:53:54'),
(7, 1, '2025-12-04 03:58:19', NULL, NULL, NULL, NULL, '2025-12-03 20:58:19'),
(8, 1, '2025-12-04 04:00:36', '2025-12-04 04:01:09', 33, '0000-00-00', '', '2025-12-03 21:00:36'),
(9, 1, '2025-12-04 04:01:13', '2025-12-04 04:01:33', 20, '0000-00-00', 'ket thuc ca 1', '2025-12-03 21:01:13'),
(10, 19, '2025-12-10 16:38:51', '2025-12-10 16:39:49', 58, '0000-00-00', '', '2025-12-10 09:38:51'),
(11, 19, '2025-12-10 16:49:40', '2025-12-10 16:49:43', 3, '0000-00-00', '', '2025-12-10 09:49:40'),
(12, 19, '2025-12-10 16:51:26', '2025-12-10 16:51:26', 0, '0000-00-00', '', '2025-12-10 09:51:26'),
(13, 19, '2025-12-10 16:51:28', '2025-12-10 16:51:29', 1, '0000-00-00', '', '2025-12-10 09:51:28'),
(14, 19, '2025-12-10 16:52:50', '2025-12-19 04:27:46', 732896, NULL, NULL, '2025-12-10 09:52:50'),
(15, 19, '2025-12-10 16:52:53', '2025-12-16 18:38:49', 524756, '0000-00-00', '', '2025-12-10 09:52:53'),
(16, 19, '2025-12-10 16:54:28', '2025-12-16 18:36:53', 524545, '0000-00-00', '', '2025-12-10 09:54:28'),
(17, 19, '2025-12-10 16:54:31', '2025-12-16 18:34:23', 524392, '0000-00-00', '', '2025-12-10 09:54:31'),
(18, 19, '2025-12-10 16:55:35', '2025-12-11 09:25:53', 59418, '0000-00-00', '', '2025-12-10 09:55:35'),
(19, 19, '2025-12-10 16:56:25', '2025-12-10 16:56:27', 2, '0000-00-00', '', '2025-12-10 09:56:25'),
(20, 19, '2025-12-10 16:57:37', '2025-12-10 16:57:42', 5, '0000-00-00', '', '2025-12-10 09:57:37'),
(21, 19, '2025-12-10 16:57:43', '2025-12-10 16:57:45', 2, '0000-00-00', '', '2025-12-10 09:57:43'),
(22, 19, '2025-12-10 16:57:46', '2025-12-10 16:57:48', 2, '0000-00-00', '', '2025-12-10 09:57:46'),
(23, 19, '2025-12-10 16:58:56', '2025-12-10 16:58:59', 3, '0000-00-00', '', '2025-12-10 09:58:56'),
(24, 19, '2025-12-10 16:59:04', '2025-12-10 16:59:05', 1, '0000-00-00', '', '2025-12-10 09:59:04'),
(25, 19, '2025-12-10 17:02:15', '2025-12-10 17:02:17', 2, '0000-00-00', '', '2025-12-10 10:02:15'),
(26, 19, '2025-12-10 17:02:21', '2025-12-10 17:02:25', 4, '0000-00-00', 'hehe', '2025-12-10 10:02:21'),
(27, 19, '2025-12-10 17:04:00', '2025-12-10 17:04:05', 5, '0000-00-00', 'aa', '2025-12-10 10:04:00'),
(28, 19, '2025-12-10 17:04:06', '2025-12-10 17:04:09', 3, '0000-00-00', 'sss', '2025-12-10 10:04:06'),
(29, 19, '2025-12-10 18:12:09', '2025-12-10 18:12:14', 5, '0000-00-00', '', '2025-12-10 11:12:09'),
(30, 19, '2025-12-11 05:58:34', '2025-12-11 05:58:49', 15, '0000-00-00', '', '2025-12-10 22:58:34'),
(31, 19, '2025-12-11 09:24:29', '2025-12-11 09:24:32', 3, '0000-00-00', '', '2025-12-11 02:24:29'),
(32, 19, '2025-12-11 09:24:37', '2025-12-11 09:24:41', 4, '0000-00-00', 'hehehehehehehheeh', '2025-12-11 02:24:37'),
(33, 19, '2025-12-11 09:25:06', '2025-12-11 09:25:18', 12, '0000-00-00', '', '2025-12-11 02:25:06'),
(34, 19, '2025-12-12 05:40:24', '2025-12-16 18:34:11', 392027, '0000-00-00', '', '2025-12-11 22:40:24'),
(35, 19, '2025-12-12 05:40:31', '2025-12-12 05:40:33', 2, '0000-00-00', '', '2025-12-11 22:40:31'),
(36, 19, '2025-12-12 06:37:10', '2025-12-12 06:37:13', 3, '0000-00-00', '', '2025-12-11 23:37:10'),
(37, 19, '2025-12-13 14:41:09', '2025-12-13 14:41:12', 3, '0000-00-00', '', '2025-12-13 07:41:09'),
(38, 19, '2025-12-14 06:20:34', '2025-12-14 06:20:36', 2, '0000-00-00', '', '2025-12-13 23:20:34'),
(39, 19, '2025-12-14 06:22:02', '2025-12-14 06:22:04', 2, '0000-00-00', '', '2025-12-13 23:22:02'),
(40, 19, '2025-12-14 06:26:57', '2025-12-14 06:27:05', 8, '0000-00-00', 'he he he he he', '2025-12-13 23:26:57'),
(41, 19, '2025-12-14 06:27:11', '2025-12-14 06:27:12', 1, '0000-00-00', '', '2025-12-13 23:27:11'),
(42, 19, '2025-12-15 03:25:54', '2025-12-15 03:26:01', 7, '0000-00-00', 'abc', '2025-12-14 20:25:54'),
(43, 19, '2025-12-16 18:34:14', '2025-12-16 18:34:15', 1, '0000-00-00', '', '2025-12-16 11:34:14'),
(44, 19, '2025-12-16 18:38:52', '2025-12-16 18:38:58', 6, '0000-00-00', '', '2025-12-16 11:38:52'),
(45, 19, '2025-12-16 19:01:21', '2025-12-16 19:01:26', 5, '0000-00-00', 'hehe', '2025-12-16 12:01:21'),
(46, 19, '2025-12-16 22:38:14', '2025-12-16 22:38:18', 4, '0000-00-00', '', '2025-12-16 15:38:14'),
(47, 19, '2025-12-17 01:53:54', '2025-12-17 01:53:57', 3, '0000-00-00', '', '2025-12-16 18:53:54'),
(48, 19, '2025-12-17 03:41:55', '2025-12-17 03:42:03', 8, '0000-00-00', '', '2025-12-16 20:41:55'),
(49, 19, '2025-12-17 04:20:14', '2025-12-17 04:20:16', 2, '0000-00-00', '', '2025-12-16 21:20:14'),
(50, 19, '2025-12-19 04:28:02', '2025-12-19 04:28:05', 3, '2025-12-19', NULL, '2025-12-19 04:28:02'),
(51, 19, '2025-12-19 04:33:34', '2025-12-19 04:33:55', 21, '2025-12-19', NULL, '2025-12-19 04:33:34'),
(52, 19, '2025-12-19 07:34:10', '2025-12-19 07:34:12', 2, '2025-12-19', NULL, '2025-12-19 07:34:10'),
(53, 19, '2025-12-19 07:34:19', '2025-12-19 07:34:22', 3, '2025-12-19', NULL, '2025-12-19 07:34:19'),
(54, 19, '2025-12-19 08:36:34', '2025-12-19 08:36:36', 2, '0000-00-00', '', '2025-12-19 01:36:34'),
(55, 19, '2025-12-19 08:37:06', '2025-12-19 08:37:08', 2, '2025-12-19', NULL, '2025-12-19 08:37:06'),
(56, 19, '2025-12-19 09:36:54', '2025-12-19 09:36:57', 3, '0000-00-00', '', '2025-12-19 02:36:54'),
(57, 19, '2025-12-20 16:41:12', '2025-12-20 16:42:07', 55, '2025-12-20', NULL, '2025-12-20 16:41:12'),
(58, 19, '2025-12-20 16:42:29', '2025-12-20 16:42:55', 26, '2025-12-20', NULL, '2025-12-20 16:42:29'),
(59, 19, '2025-12-20 16:44:24', '2025-12-20 16:44:42', 18, '2025-12-20', NULL, '2025-12-20 16:44:24'),
(60, 19, '2025-12-20 16:45:56', '2025-12-20 16:46:11', 15, '2025-12-20', NULL, '2025-12-20 16:45:56'),
(61, 19, '2025-12-20 16:47:33', '2025-12-20 16:47:37', 4, '2025-12-20', NULL, '2025-12-20 16:47:33'),
(62, 19, '2025-12-20 16:48:01', '2025-12-20 16:48:03', 2, '2025-12-20', NULL, '2025-12-20 16:48:01'),
(63, 19, '2025-12-20 23:48:28', '2025-12-20 23:48:32', 4, '2025-12-20', NULL, '2025-12-20 16:48:28'),
(64, 19, '2025-12-20 23:49:49', '2025-12-20 23:50:07', 18, '2025-12-20', NULL, '2025-12-20 16:49:49'),
(65, 19, '2025-12-20 23:57:15', '2025-12-20 23:57:53', 38, '2025-12-20', NULL, '2025-12-20 16:57:15'),
(66, 19, '2025-12-22 00:26:35', '2025-12-22 00:26:54', 19, '2025-12-22', NULL, '2025-12-21 17:26:35'),
(67, 19, '2025-12-22 00:40:36', '2025-12-22 00:40:51', 15, '2025-12-22', NULL, '2025-12-21 17:40:36'),
(68, 19, '2025-12-22 00:41:42', '2025-12-22 00:41:45', 3, '2025-12-22', NULL, '2025-12-21 17:41:42'),
(69, 19, '2025-12-22 00:44:31', '2025-12-22 00:44:33', 2, '2025-12-22', NULL, '2025-12-21 17:44:31'),
(70, 19, '2025-12-22 11:17:28', '2025-12-22 11:17:32', 4, '2025-12-22', NULL, '2025-12-22 04:17:28'),
(71, 19, '2025-12-22 11:32:21', '2025-12-22 11:34:13', 112, '2025-12-22', NULL, '2025-12-22 04:32:21'),
(72, 19, '2025-12-23 00:51:44', '2025-12-23 00:51:46', 2, '2025-12-23', NULL, '2025-12-22 17:51:44'),
(73, 19, '2025-12-23 00:52:21', '2025-12-23 00:52:23', 2, '2025-12-23', NULL, '2025-12-22 17:52:21'),
(74, 19, '2025-12-23 00:52:38', '2025-12-23 00:52:40', 2, '2025-12-23', NULL, '2025-12-22 17:52:38'),
(75, 19, '2025-12-23 00:52:55', '2025-12-23 00:52:57', 2, '2025-12-23', NULL, '2025-12-22 17:52:55'),
(76, 19, '2025-12-24 08:07:04', '2025-12-24 08:07:07', 3, '2025-12-24', NULL, '2025-12-24 01:07:04');

--
-- Các ràng buộc cho các bảng đã đổ
--

--
-- Các ràng buộc cho bảng `account_transactions`
--
ALTER TABLE `account_transactions`
  ADD CONSTRAINT `fk_at_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Các ràng buộc cho bảng `orders`
--
ALTER TABLE `orders`
  ADD CONSTRAINT `fk_orders_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Các ràng buộc cho bảng `reviews`
--
ALTER TABLE `reviews`
  ADD CONSTRAINT `fk_reviews_order` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_reviews_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Các ràng buộc cho bảng `work_sessions`
--
ALTER TABLE `work_sessions`
  ADD CONSTRAINT `fk_ws_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
