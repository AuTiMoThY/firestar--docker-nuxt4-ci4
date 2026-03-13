-- 法律聲明頁面內容（單筆）
-- 執行順序：在 08 之後

SET NAMES utf8mb4;

CREATE TABLE IF NOT EXISTS `app_legal` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT COMMENT '主鍵',
  `content` longtext COMMENT '頁面內容（HTML，TiptapEditor）',
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci
COMMENT='法律聲明頁面（app_legal）';
