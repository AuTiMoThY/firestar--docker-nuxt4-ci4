-- 首頁兩連結（男性系列 / 女性系列最新商品）
-- 執行順序：在 04 之後

SET NAMES utf8mb4;

CREATE TABLE IF NOT EXISTS `home_links` (
  `id` tinyint UNSIGNED NOT NULL AUTO_INCREMENT COMMENT '主鍵',
  `title` varchar(100) NOT NULL DEFAULT '' COMMENT '標題',
  `url` varchar(500) NOT NULL DEFAULT '' COMMENT '連結網址',
  `image_path` varchar(255) NOT NULL DEFAULT '' COMMENT '圖片檔名（存於 uploads/home_links/）',
  `sort_order` tinyint NOT NULL DEFAULT 0 COMMENT '排序',
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci
COMMENT='首頁區塊連結（男性/女性系列）';

INSERT INTO `home_links` (`id`, `title`, `url`, `image_path`, `sort_order`) VALUES
(1, '男性系列最新商品', '/new-products?series=1', '', 0),
(2, '女性系列最新商品', '/new-products?series=2', '', 1)
ON DUPLICATE KEY UPDATE `title` = VALUES(`title`);
