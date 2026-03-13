-- 若 home_banner 表已存在且尚未有連結欄位，請執行此檔「一次」。
-- 新安裝者若已執行 04_init_home_banner.sql（已含 link 欄位）則不需執行本檔。

SET NAMES utf8mb4;

ALTER TABLE `home_banner`
  ADD COLUMN `link_type` varchar(20) NOT NULL DEFAULT '' COMMENT '連結類型：空=無連結、product=商品、custom=自訂' AFTER `sort_order`,
  ADD COLUMN `link_product_id` bigint UNSIGNED NOT NULL DEFAULT 0 COMMENT '連結商品 ID（link_type=product 時使用）' AFTER `link_type`,
  ADD COLUMN `link_url` varchar(500) NOT NULL DEFAULT '' COMMENT '自訂連結網址（link_type=custom 時使用）' AFTER `link_product_id`;
