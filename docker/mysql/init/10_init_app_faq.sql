-- 常見問題：頁面說明 + 分類 + 問題清單
-- 執行順序：在 09 之後

SET NAMES utf8mb4;

-- 常見問題頁面說明（單筆，頁首說明區塊）
CREATE TABLE IF NOT EXISTS `app_faq` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT COMMENT '主鍵',
  `content` longtext COMMENT '頁面說明內容（HTML，TiptapEditor）',
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci
COMMENT='常見問題頁面說明（app_faq）';

-- 常見問題分類（如：公司問題、產品問題、購買問題）
CREATE TABLE IF NOT EXISTS `app_faq_category` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT COMMENT '主鍵',
  `name` varchar(100) NOT NULL DEFAULT '' COMMENT '分類名稱',
  `sort_order` int NOT NULL DEFAULT 0 COMMENT '排序',
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_sort_order` (`sort_order`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci
COMMENT='常見問題分類（app_faq_category）';

-- 常見問題項目（標題支援簡易 HTML/顏色，內容為完整 TiptapEditor）
CREATE TABLE IF NOT EXISTS `app_faq_item` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT COMMENT '主鍵',
  `category_id` bigint UNSIGNED NOT NULL COMMENT '分類 ID',
  `title` text COMMENT '問題標題（簡易 HTML，僅文字顏色）',
  `content` longtext COMMENT '問題內容（HTML，TiptapEditor）',
  `sort_order` int NOT NULL DEFAULT 0 COMMENT '排序',
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_category_sort` (`category_id`, `sort_order`),
  CONSTRAINT `fk_faq_item_category` FOREIGN KEY (`category_id`) REFERENCES `app_faq_category` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci
COMMENT='常見問題項目（app_faq_item）';
