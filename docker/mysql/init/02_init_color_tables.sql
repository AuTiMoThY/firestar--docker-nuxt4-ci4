-- 顏色清單與產品顏色表（與舊版 firestar 相容欄位命名）
-- 執行順序：在 01_init_system_tables.sql 之後
-- 編號 (cl_no) 可重複。若 DB 曾用舊版建表有 UNIQUE，請執行：
--   ALTER TABLE color_list DROP INDEX uk_cl_no;
--   ALTER TABLE color_list ADD KEY idx_cl_no (cl_no);

SET NAMES utf8mb4;

-- --------------------------------------------------------
-- 資料表結構 `color_list`（顏色主檔：編號+名稱，供下拉/篩選）
-- --------------------------------------------------------
DROP TABLE IF EXISTS `color_list`;
CREATE TABLE `color_list` (
  `cl_id` int(11) UNSIGNED NOT NULL AUTO_INCREMENT COMMENT '主鍵',
  `cl_no` varchar(10) NOT NULL COMMENT '顏色編號',
  `cl_name` varchar(100) NOT NULL COMMENT '顏色名稱',
  `sort_order` int(11) NOT NULL DEFAULT 0 COMMENT '排序（可選）',
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`cl_id`),
  KEY `idx_cl_no` (`cl_no`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci COMMENT='顏色清單主檔';

-- --------------------------------------------------------
-- 資料表結構 `pdt_color`（款號+顏色+圖片）
-- --------------------------------------------------------
DROP TABLE IF EXISTS `pdt_color`;
CREATE TABLE `pdt_color` (
  `c_id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT COMMENT '主鍵',
  `c_no` varchar(10) NOT NULL COMMENT '顏色編號（對應 color_list.cl_no）',
  `c_stylenum` varchar(20) NOT NULL COMMENT '款號',
  `c_name` varchar(100) NOT NULL COMMENT '顏色名稱',
  `c_pic` varchar(255) NOT NULL DEFAULT '' COMMENT '圖檔路徑/檔名',
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`c_id`),
  KEY `idx_c_no` (`c_no`),
  KEY `idx_c_stylenum` (`c_stylenum`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci COMMENT='產品顏色（款號+顏色+圖）';
