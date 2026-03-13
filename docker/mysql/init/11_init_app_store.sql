-- 經銷據點 app_store（與前台 store.vue 靜態資料結構一致：門市名稱、地址、電話，依地區分類）
-- 執行順序：在 10_init_app_faq.sql 之後

SET NAMES utf8mb4;

-- --------------------------------------------------------
-- 資料表結構 `app_store`
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS `app_store` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT COMMENT '主鍵',
  `area` varchar(20) NOT NULL COMMENT '地區：north/middle/south/east/islands',
  `store` varchar(200) NOT NULL DEFAULT '' COMMENT '門市名稱',
  `addr` varchar(500) NOT NULL DEFAULT '' COMMENT '地址',
  `phone` varchar(50) NOT NULL DEFAULT '' COMMENT '電話',
  `sort_order` int NOT NULL DEFAULT 0 COMMENT '排序',
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_area` (`area`),
  KEY `idx_area_sort` (`area`, `sort_order`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci
COMMENT='經銷據點（app_store）';
