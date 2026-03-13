-- 首頁最新商品（固定 3 個位置，自由選擇商品與圖片）
-- 執行順序：在 03 之後（依賴 pdt）

SET NAMES utf8mb4;

CREATE TABLE IF NOT EXISTS `home_new_pdt` (
  `id` tinyint UNSIGNED NOT NULL COMMENT '位置 ID（1~3）',
  `product_id` bigint UNSIGNED NOT NULL DEFAULT 0 COMMENT '商品 ID（pdt.id，0 表示未設定）',
  `pic` varchar(255) NOT NULL DEFAULT '' COMMENT '首頁用自訂圖檔名（可選，存於 uploads/home_new_pdt/）',
  `sort_order` tinyint NOT NULL DEFAULT 0 COMMENT '排序（預設 0，可保留未來擴充）',
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci
COMMENT='首頁最新商品（固定 3 個位置）';

-- 預設建立三個位置
INSERT INTO `home_new_pdt` (`id`, `product_id`, `pic`, `sort_order`)
VALUES
  (1, 0, '', 0),
  (2, 0, '', 1),
  (3, 0, '', 2)
ON DUPLICATE KEY UPDATE
  `sort_order` = VALUES(`sort_order`);

