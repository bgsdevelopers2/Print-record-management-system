-- Cloudflare D1 (SQLite) Schema and Seed Data for PBRMS (prms)
-- Converted from pbrms_db.sql

PRAGMA foreign_keys = ON;

-- --------------------------------------------------------
-- Table: category_list
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS `category_list` (
  `id` INTEGER PRIMARY KEY AUTOINCREMENT,
  `name` TEXT NOT NULL,
  `description` TEXT NOT NULL,
  `status` INTEGER NOT NULL DEFAULT 1,
  `delete_flag` INTEGER NOT NULL DEFAULT 0,
  `date_created` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `date_updated` DATETIME DEFAULT NULL
);

INSERT OR IGNORE INTO `category_list` (`id`, `name`, `description`, `status`, `delete_flag`, `date_created`, `date_updated`) VALUES
(1, 'Documents', 'This category is for the document types of printing.', 1, 0, '2022-01-26 09:22:05', NULL),
(2, 'Tarpaulin', 'This printing category is for the banners or tarpaulins.', 1, 0, '2022-01-26 09:22:52', NULL),
(3, 'Shirt', 'This category is for all shirt printing.', 1, 0, '2022-01-26 09:23:20', NULL),
(4, 'Sample 101', 'Sample 101', 0, 0, '2022-01-26 09:24:17', '2022-01-26 09:24:25'),
(5, 'To Delete', 'Sample deleted Category.', 0, 1, '2022-01-26 09:25:12', '2022-01-26 09:25:37');

-- --------------------------------------------------------
-- Table: price_list
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS `price_list` (
  `id` INTEGER PRIMARY KEY AUTOINCREMENT,
  `category_id` INTEGER NOT NULL,
  `size` TEXT NOT NULL,
  `price` REAL NOT NULL DEFAULT 0,
  `status` INTEGER NOT NULL DEFAULT 1,
  `delete_flag` INTEGER NOT NULL DEFAULT 0,
  `date_created` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `date_updated` DATETIME DEFAULT NULL,
  FOREIGN KEY (`category_id`) REFERENCES `category_list` (`id`) ON DELETE CASCADE
);

CREATE INDEX IF NOT EXISTS `idx_price_list_category_id` ON `price_list` (`category_id`);

INSERT OR IGNORE INTO `price_list` (`id`, `category_id`, `size`, `price`, `status`, `delete_flag`, `date_created`, `date_updated`) VALUES
(1, 1, 'Legal (8.5 X 14 in)', 5, 1, 0, '2022-01-26 09:50:30', '2022-01-26 10:22:10'),
(2, 1, 'Short (8.5 x 10.5 in)', 3, 1, 0, '2022-01-26 09:51:26', '2022-01-26 10:22:17'),
(3, 1, 'A4 (210 x 297 mm)', 5, 1, 0, '2022-01-26 09:51:46', NULL),
(4, 1, 'A3 (297 x 420 mm)', 6, 1, 0, '2022-01-26 09:52:05', NULL),
(5, 1, 'Α0 (84.1 x 118.9 cm)', 50, 1, 0, '2022-01-26 09:54:03', NULL),
(6, 2, '2 x 3 ft.', 200, 1, 0, '2022-01-26 09:55:53', NULL),
(7, 2, ' 4 x 2 ft', 250, 1, 0, '2022-01-26 09:56:16', '2022-01-26 09:56:58'),
(8, 2, '3 x 4 ft.', 300, 1, 0, '2022-01-26 09:56:33', '2022-01-26 09:57:11'),
(9, 2, '4 x 4 ft.', 350, 1, 0, '2022-01-26 09:56:43', '2022-01-26 09:57:22'),
(10, 3, 'A4 Front and Back', 250, 1, 0, '2022-01-26 10:18:13', NULL),
(12, 3, '8.5 x 14.5 Front 4 x 6 back ', 220, 1, 0, '2022-01-26 10:19:18', NULL),
(13, 3, 'A4 Front Only', 180, 1, 0, '2022-01-26 10:19:36', NULL);

-- --------------------------------------------------------
-- Table: system_info
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS `system_info` (
  `id` INTEGER PRIMARY KEY AUTOINCREMENT,
  `meta_field` TEXT NOT NULL,
  `meta_value` TEXT NOT NULL
);

INSERT OR IGNORE INTO `system_info` (`id`, `meta_field`, `meta_value`) VALUES
(1, 'name', 'Printing Business Records Management System'),
(6, 'short_name', 'PBRMS - PHP'),
(11, 'logo', 'uploads/logo-1643159281.png'),
(13, 'user_avatar', 'uploads/user_avatar.jpg'),
(14, 'cover', 'uploads/cover-1643159372.png');

-- --------------------------------------------------------
-- Table: transaction_list
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS `transaction_list` (
  `id` INTEGER PRIMARY KEY AUTOINCREMENT,
  `code` TEXT NOT NULL,
  `client_name` TEXT NOT NULL,
  `client_contact` TEXT NOT NULL,
  `client_address` TEXT NOT NULL,
  `total_amount` REAL NOT NULL DEFAULT 0,
  `paid_amount` REAL NOT NULL DEFAULT 0,
  `balance` REAL NOT NULL DEFAULT 0,
  `payment_status` INTEGER NOT NULL DEFAULT 0,
  `status` INTEGER NOT NULL DEFAULT 0,
  `date_created` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `date_updated` DATETIME DEFAULT NULL
);

INSERT OR IGNORE INTO `transaction_list` (`id`, `code`, `client_name`, `client_contact`, `client_address`, `total_amount`, `paid_amount`, `balance`, `payment_status`, `status`, `date_created`, `date_updated`) VALUES
(3, '202201-00001', 'John D Smith', '09123456789', 'Sample Address only', 78, 50, 28, 1, 0, '2022-01-26 13:06:16', '2022-01-26 14:16:41'),
(5, '202201-00002', 'Claire Blake', '09789456123', 'Over Here', 4140, 4140, 0, 2, 2, '2022-01-26 14:20:06', '2022-01-26 14:26:09');

-- --------------------------------------------------------
-- Table: payment_history
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS `payment_history` (
  `id` INTEGER PRIMARY KEY AUTOINCREMENT,
  `transaction_id` INTEGER NOT NULL,
  `amount` REAL NOT NULL DEFAULT 0,
  `date_created` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `date_updated` DATETIME DEFAULT NULL,
  FOREIGN KEY (`transaction_id`) REFERENCES `transaction_list` (`id`) ON DELETE CASCADE
);

CREATE INDEX IF NOT EXISTS `idx_payment_history_transaction_id` ON `payment_history` (`transaction_id`);

INSERT OR IGNORE INTO `payment_history` (`id`, `transaction_id`, `amount`, `date_created`, `date_updated`) VALUES
(4, 3, 25, '2022-01-26 14:16:31', NULL),
(5, 3, 25, '2022-01-26 14:16:41', NULL),
(7, 5, 1500, '2022-01-26 14:20:06', '2022-01-26 14:20:30'),
(8, 5, 2640, '2022-01-26 14:20:50', NULL);

-- --------------------------------------------------------
-- Table: transaction_items
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS `transaction_items` (
  `transaction_id` INTEGER NOT NULL,
  `price_id` INTEGER NOT NULL,
  `price` REAL NOT NULL DEFAULT 0,
  `quantity` REAL NOT NULL DEFAULT 0,
  `total` REAL NOT NULL DEFAULT 0,
  `date_updated` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`transaction_id`) REFERENCES `transaction_list` (`id`) ON DELETE CASCADE,
  FOREIGN KEY (`price_id`) REFERENCES `price_list` (`id`) ON DELETE CASCADE
);

CREATE INDEX IF NOT EXISTS `idx_transaction_items_transaction_id` ON `transaction_items` (`transaction_id`);
CREATE INDEX IF NOT EXISTS `idx_transaction_items_price_id` ON `transaction_items` (`price_id`);

INSERT OR IGNORE INTO `transaction_items` (`transaction_id`, `price_id`, `price`, `quantity`, `total`, `date_updated`) VALUES
(3, 4, 6, 3, 18, '2022-01-26 13:42:06'),
(3, 3, 5, 6, 30, '2022-01-26 13:42:06'),
(3, 1, 5, 6, 30, '2022-01-26 13:42:06'),
(5, 12, 220, 5, 1100, '2022-01-26 14:20:06'),
(5, 10, 250, 10, 2500, '2022-01-26 14:20:06'),
(5, 13, 180, 3, 540, '2022-01-26 14:20:06');

-- --------------------------------------------------------
-- Table: users
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS `users` (
  `id` INTEGER PRIMARY KEY AUTOINCREMENT,
  `firstname` TEXT NOT NULL,
  `middlename` TEXT DEFAULT NULL,
  `lastname` TEXT NOT NULL,
  `username` TEXT NOT NULL,
  `password` TEXT NOT NULL,
  `avatar` TEXT DEFAULT NULL,
  `last_login` DATETIME DEFAULT NULL,
  `type` INTEGER NOT NULL DEFAULT 0,
  `status` INTEGER NOT NULL DEFAULT 1,
  `date_added` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `date_updated` DATETIME DEFAULT NULL
);

INSERT OR IGNORE INTO `users` (`id`, `firstname`, `middlename`, `lastname`, `username`, `password`, `avatar`, `last_login`, `type`, `status`, `date_added`, `date_updated`) VALUES
(1, 'Adminstrator', NULL, 'Admin', 'admin', '0192023a7bbd73250516f069df18b500', 'uploads/avatar-1.png?v=1639468007', NULL, 1, 1, '2021-01-20 14:02:37', '2021-12-14 15:47:08'),
(7, 'Samantha', NULL, 'Lou', 'sam23', '45bff2a14658fc9b21c6e5e9bf75186b', 'uploads/avatar-7.png?v=1643180426', NULL, 2, 1, '2022-01-26 15:00:26', '2022-01-26 15:00:26');
