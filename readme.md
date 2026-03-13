# 全端 Web + Docker

基於 **Nuxt 4** 和 **CodeIgniter 4** 的全端 Web 應用專案，採用前後端分離架構，使用 Docker 容器化部署。

## 🚀 快速開始

### 前置需求

- **Docker Desktop**（Windows/Mac）或 **Docker Engine**（Linux）
  - 版本要求：Docker 20.10+ 和 Docker Compose v2.0+
  - **Windows 使用者注意**：Docker Desktop 需要 WSL 2（Windows Subsystem for Linux 2）
    - Windows 10 版本 2004 或更高版本（組建 19041+）
    - 如果未啟用 WSL 2，請參考下方「故障排除」區塊的 WSL 2 啟用指南
- **Git**（用於克隆專案）

### 安裝步驟

1. **複製環境變數檔案**：

   ```bash
   # Windows (CMD)
   copy env.example .env

   # Windows (PowerShell)
   Copy-Item env.example .env

   # Mac/Linux
   cp env.example .env
   ```

2. **編輯 `.env` 檔案**，修改以下重要配置：

   ```env
   # 資料庫密碼（請務必修改！）
   MYSQL_ROOT_PASSWORD=your_secure_password
   MYSQL_PASSWORD=your_secure_password

   # 資料庫名稱
   MYSQL_DATABASE=your_database_name
   ```

3. **確認 Docker Desktop 已啟動**（Windows/Mac）：

   ⚠️ **重要**：執行 `docker compose` 命令前，請確認 Docker Desktop 已啟動並運行中。

   - 檢查工作列是否有 Docker 圖示（鯨魚圖示）
   - 圖示應顯示為「Running」狀態（非轉圈或錯誤狀態）
   - 如果未啟動，請先啟動 Docker Desktop 並等待完全載入

   **驗證 Docker 是否正常運行**：
   ```bash
   docker version
   # 或
   docker ps
   ```

   **驗證 Docker Compose 是否正常**：
   ```bash
   docker compose version
   # 如果上述命令失敗，嘗試舊版格式
   docker-compose version
   ```

   如果出現 `failed to connect to the docker API` 錯誤，通常是因為 Docker Desktop 未啟動。如果 `docker version` 正常但 `docker compose` 失敗，請參考下方「[故障排除](#-故障排除)」區塊。

4. **啟動後端與資料庫**（預設不含前台／後台，建議本機跑 Nuxt 以保留 auto-import）：

   ```bash
   docker compose up -d
   ```

   預設會啟動：**API**、**MySQL**、**phpMyAdmin**。  
   若要連前台與後台也用容器一併啟動，可選用：`docker compose --profile nuxt up -d`

5. **等待服務啟動**（首次啟動需要下載映像檔，約 5-10 分鐘）

6. **初始化資料庫**（首次使用）：

   - 方法 1：將 SQL 檔案放在 docker/mysql/init/ 目錄下
     容器啟動時會自動執行該目錄下的所有 .sql 檔案
   - 方法 2：啟動 phpMyAdmin 匯入 .sql 檔案

   **更改資料庫名稱**：
   
   如果您需要更改資料庫名稱，請按照以下步驟操作：
   
   1. **修改 `.env` 檔案**中的資料庫名稱：
      ```env
      MYSQL_DATABASE=your_new_database_name
      DB_DATABASE=your_new_database_name  # 確保與 MYSQL_DATABASE 一致
      ```
   
   2. **更新字符集初始化腳本**（`docker/mysql/init/00_init_database_charset.sql`）：
      - 將腳本中的 `firestar` 替換為您的新資料庫名稱
      - 或使用動態方法（見腳本中的註釋說明）
   
   3. **重新初始化資料庫**（⚠️ 注意：此操作會刪除現有資料）：
      ```bash
      # 停止服務並刪除資料庫 Volume
      docker compose down -v
      
      # 重新啟動服務（會使用新的資料庫名稱）
      docker compose up -d
      ```
   
   ⚠️ **重要提醒**：
   - 更改資料庫名稱需要重新初始化，會刪除所有現有資料
   - 如果資料庫中已有重要資料，請先備份：
     ```bash
     docker compose exec mysql mysqldump -u root -p${MYSQL_ROOT_PASSWORD} ${MYSQL_DATABASE} > backup.sql
     ```
   - 修改資料庫名稱後，所有初始化腳本會在新資料庫中執行

7. **訪問應用**（預設僅後端與資料庫）：

   - **後端 API**：http://localhost:8082
   - **phpMyAdmin**：http://localhost:8083  
   - **前台**：http://localhost:8080（需本機執行或使用 `--profile nuxt`，見下方）
   - **管理後台**：http://localhost:8081（需本機執行或使用 `--profile nuxt`，見下方）

8. **本機開發前台／後台（推薦）**

   在已執行 `docker compose up -d` 的前提下，於本機跑 Nuxt，可保留 Nuxt 4 auto-import 與較佳 HMR：

   ```bash
   # 後台
   cd admin
   pnpm install
   pnpm dev
   # 預設 API：http://localhost:8082，後台：http://localhost:8081

   # 前台（另開終端）
   cd frontend
   pnpm install
   pnpm dev
   # 預設 API：http://localhost:8082，前台：http://localhost:8080
   ```

   若 API 埠號或網址不同，可設環境變數：`NUXT_PUBLIC_API_BASE=http://localhost:8082`（或於各專案 `.env` / `nuxt.config` 調整）。

9. **選用：全部用 Docker 啟動（含前台、後台）**

   ```bash
   docker compose --profile nuxt up -d
   ```

   此時前台、後台也會在容器內執行，訪問同上（8080 / 8081）。

10. **靜態網站生成** (Generate)

    - **本機**（在 frontend 目錄）：`pnpm generate`
    - **Docker**（有使用 `--profile nuxt` 時）：`docker compose --profile nuxt run --rm frontend sh -c "pnpm generate"`

## 📋 常用命令

```bash
# 預設啟動（API + MySQL + phpMyAdmin）
docker compose up -d

# 含前台、後台一併啟動
docker compose --profile nuxt up -d

# 查看服務狀態
docker compose ps

# 查看日誌
docker compose logs -f

# 停止服務
docker compose down

# 重新啟動服務
docker compose restart

# 進入容器（admin / frontend 需先以 --profile nuxt 啟動）
docker compose exec api bash
docker compose exec admin sh
docker compose exec frontend sh
```

## 🔧 故障排除

### Docker Desktop 連接錯誤

**錯誤訊息**：
```
failed to connect to the docker API at npipe:////./pipe/dockerDesktopLinuxEngine
check if the path is correct and if the daemon is running
```

**原因**：Docker Desktop 未啟動或未完全載入。

**解決方法**：

1. **確認 Docker Desktop 已啟動**
   - 檢查 Windows 工作列是否有 Docker 圖示（鯨魚圖示）
   - 如果沒有，請從開始選單啟動 Docker Desktop

2. **等待 Docker Desktop 完全載入**
   - 啟動後等待圖示停止轉圈
   - 狀態應顯示為「Running」（運行中）

3. **驗證 Docker 是否正常**
   ```bash
   docker version
   ```
   應該顯示 Docker 版本資訊，而非錯誤訊息。

4. **如果 `docker version` 正常，但 `docker compose` 仍失敗**

   這種情況可能是 Docker Compose 版本或連接問題，請嘗試：

   **a. 檢查 Docker Compose 版本**
   ```bash
   docker compose version
   ```
   確認版本為 v2.0+。如果命令不存在，可能需要使用舊版命令：
   ```bash
   docker-compose version
   ```

   **b. 嘗試使用舊版命令格式**
   如果 `docker compose` 失敗，可以嘗試使用舊版格式（注意有連字號）：
   ```bash
   docker-compose up -d
   ```

   **c. 重新啟動 Docker Desktop**
   - 右鍵工作列 Docker 圖示 → Restart Docker Desktop
   - 等待完全重啟後再試

   **d. 檢查 Docker Compose 配置**
   ```bash
   # 驗證 compose.yaml 檔案格式
   docker compose config
   ```

   **e. 以系統管理員權限執行**
   - 右鍵 PowerShell/CMD → 以系統管理員身分執行
   - 再執行 `docker compose up -d`

5. **如果仍無法連接**
   - 檢查 Windows 功能是否啟用 WSL 2 或 Hyper-V（視 Docker Desktop 版本而定）
   - 確認 Docker Desktop 已正確安裝並更新到最新版本
   - 檢查防火牆或防毒軟體是否阻擋 Docker

### WSL 2 未啟用問題

**問題**：Docker Desktop 在 Windows 上需要 WSL 2（Windows Subsystem for Linux 2）才能運行。如果未啟用 WSL 2，Docker Desktop 可能無法正常啟動。

**檢查 WSL 2 是否已啟用**：

```powershell
# 在 PowerShell（系統管理員）中執行
wsl --status
```

如果顯示「WSL 2 需要更新其核心元件」或「未安裝 WSL」，請按照以下步驟啟用。

**啟用 WSL 2 的步驟**：

1. **以系統管理員權限開啟 PowerShell**
   - 按 `Win + X` → 選擇「Windows PowerShell (系統管理員)」或「終端機 (系統管理員)」
   - 或右鍵開始選單 → Windows PowerShell (系統管理員)

2. **啟用 WSL 功能**
   ```powershell
   dism.exe /online /enable-feature /featurename:Microsoft-Windows-Subsystem-Linux /all /norestart
   ```

3. **啟用虛擬機器平台功能**
   ```powershell
   dism.exe /online /enable-feature /featurename:VirtualMachinePlatform /all /norestart
   ```

4. **重新啟動電腦**
   - 執行上述命令後，系統會提示重新啟動
   - 請重新啟動電腦以完成安裝

5. **下載並安裝 WSL 2 Linux 核心更新套件**
   - 訪問：https://aka.ms/wsl2kernel
   - 下載並執行 `wsl_update_x64.msi`（或對應您系統的版本）
   - 安裝完成後，重新啟動電腦

6. **設定 WSL 2 為預設版本**
   ```powershell
   # 重新啟動後，以系統管理員權限開啟 PowerShell
   wsl --set-default-version 2
   ```

7. **安裝 Linux 發行版（可選，但建議）**
   ```powershell
   # 查看可用的發行版
   wsl --list --online
   
   # 安裝 Ubuntu（推薦）
   wsl --install -d Ubuntu
   ```
   或從 Microsoft Store 安裝 Ubuntu。

8. **驗證 WSL 2 已啟用**
   ```powershell
   wsl --status
   ```
   應該顯示「預設版本：2」

9. **重新啟動 Docker Desktop**
   - 啟用 WSL 2 後，重新啟動 Docker Desktop
   - 在 Docker Desktop 設定中確認已啟用 WSL 2 整合：
     - 開啟 Docker Desktop
     - 進入 Settings → General
     - 確認「Use the WSL 2 based engine」已勾選
     - 進入 Settings → Resources → WSL Integration
     - 確認已啟用 WSL 整合

**替代方案：使用 Hyper-V（不推薦）**

如果您的 Windows 版本不支援 WSL 2，或需要使用 Hyper-V：

1. **啟用 Hyper-V**
   ```powershell
   # 在系統管理員 PowerShell 中執行
   Enable-WindowsOptionalFeature -Online -FeatureName Microsoft-Hyper-V -All
   ```

2. **重新啟動電腦**

3. **在 Docker Desktop 中切換到 Hyper-V 模式**
   - 開啟 Docker Desktop → Settings → General
   - 取消勾選「Use the WSL 2 based engine」

**注意事項**：
- ⚠️ WSL 2 需要 Windows 10 版本 2004 或更高版本（組建 19041 或更高）
- ⚠️ 啟用 WSL 2 後需要重新啟動電腦
- ⚠️ 某些企業版 Windows 可能已由 IT 管理員限制啟用 WSL，請聯繫 IT 部門
- ✅ WSL 2 是 Docker Desktop 的推薦方式，效能較好

### 其他常見問題

更多故障排除資訊請參考：[Docker FAQ](docs/docker/docker-faq.md)

## 📚 更多資訊

詳細文件請參考：[完整文件](DOCS.md)

---

**最後更新**：2026-01-15
