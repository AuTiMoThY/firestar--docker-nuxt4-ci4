-- 最新商品管理表（依系列選商品，無檔期概念）
-- 執行順序：在 02_init_color_tables.sql 之後

SET NAMES utf8mb4;

-- --------------------------------------------------------
-- 資料表結構 `new_products`
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS `new_products` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT COMMENT '主鍵',
  `series_id` int UNSIGNED NOT NULL COMMENT '系列 ID（1=男性、2=女性、3=高爾夫，對應 pdt_category.id）',
  `product_id` bigint UNSIGNED NOT NULL COMMENT '商品 ID（對應 pdt.id）',
  `sort_order` int NOT NULL DEFAULT 0 COMMENT '排序（數字越小越前面）',
  `created_at` timestamp NULL DEFAULT current_timestamp() COMMENT '建立時間',
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp() COMMENT '更新時間',
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_series_product` (`series_id`, `product_id`),
  KEY `idx_series_sort` (`series_id`, `sort_order`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci
COMMENT='最新商品管理（依系列選商品）';
