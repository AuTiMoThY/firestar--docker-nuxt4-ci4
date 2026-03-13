-- ============================================
-- MySQL 資料庫字符集初始化腳本
-- ============================================
-- 此腳本確保資料庫使用 utf8mb4 字符集和 utf8mb4_general_ci 排序規則
-- 檔案名稱以 00_ 開頭，確保在其他腳本之前執行
-- ============================================

-- 設置 MySQL 伺服器的預設字符集和排序規則
-- 這會影響所有新創建的資料庫和表
SET GLOBAL character_set_server = 'utf8mb4';
SET GLOBAL collation_server = 'utf8mb4_general_ci';

-- 設置當前會話的字符集
SET NAMES utf8mb4 COLLATE utf8mb4_general_ci;

-- 獲取當前資料庫名稱並設置字符集
-- MySQL 會自動創建 MYSQL_DATABASE 環境變數指定的資料庫
-- 並在執行初始化腳本時自動切換到該資料庫
-- 因此我們可以使用 DATABASE() 函數動態獲取資料庫名稱

-- 動態獲取並設置當前資料庫的字符集
-- 此方法適用於任何資料庫名稱，無需手動修改
SET @db_name = DATABASE();
SET @sql = CONCAT('ALTER DATABASE `', @db_name, '` CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- 備用方法（如果上述動態方法不適用，可以取消註釋並手動指定資料庫名稱）：
-- ALTER DATABASE `firestar` CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;

-- ============================================
-- 注意事項：
-- 1. 此腳本使用動態方法自動獲取資料庫名稱，無需手動修改
-- 2. 如果修改了 .env 文件中的 MYSQL_DATABASE，此腳本會自動適應新的資料庫名稱
-- 3. 此腳本只在首次初始化時執行（當資料庫 Volume 為空時）
-- 4. 如果資料庫已存在且需要修改字符集，可以手動執行：
--    ALTER DATABASE `your_database_name` CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
-- 5. MySQL 8.0 預設字符集已經是 utf8mb4，但明確設置可以確保一致性
-- 6. 如需重新初始化資料庫，請執行：docker compose down -v && docker compose up -d
-- ============================================
