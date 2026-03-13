-- 首頁橫幅（Banner）表
-- 執行順序：在 03 之後

SET NAMES utf8mb4;

CREATE TABLE IF NOT EXISTS `home_banner` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT COMMENT '主鍵',
  `position` tinyint UNSIGNED NOT NULL COMMENT '位置：1=上方、2=下方',
  `pic` varchar(255) NOT NULL DEFAULT '' COMMENT 'PC 圖檔名',
  `pic_m` varchar(255) NOT NULL DEFAULT '' COMMENT '手機圖檔名',
  `sort_order` int NOT NULL DEFAULT 0 COMMENT '排序',
  `link_type` varchar(20) NOT NULL DEFAULT '' COMMENT '連結類型：空=無連結、product=商品、custom=自訂',
  `link_product_id` bigint UNSIGNED NOT NULL DEFAULT 0 COMMENT '連結商品 ID（link_type=product 時使用）',
  `link_url` varchar(500) NOT NULL DEFAULT '' COMMENT '自訂連結網址（link_type=custom 時使用）',
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_position_sort` (`position`, `sort_order`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci
COMMENT='首頁橫幅（home_banner）';
