-- 首頁精選商品（最多 4 項）
-- 執行順序：在 03 之後（依賴 pdt）

SET NAMES utf8mb4;

CREATE TABLE IF NOT EXISTS `home_top_pdt` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT COMMENT '主鍵',
  `product_id` bigint UNSIGNED NOT NULL COMMENT '商品 ID（pdt.id）',
  `sort_order` int NOT NULL DEFAULT 0 COMMENT '排序',
  `custom_pic` varchar(255) NOT NULL DEFAULT '' COMMENT '首頁用自訂圖檔名（可選，存於 uploads/featured/）',
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_product` (`product_id`),
  KEY `idx_sort` (`sort_order`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci
COMMENT='首頁精選商品（最多4項，home_top_pdt）';
