// https://nuxt.com/docs/api/configuration/nuxt-config
import tailwindcss from "@tailwindcss/vite";

// 判斷是否為生產環境（generate/build）
const processEnv = (
    globalThis as { process?: { env?: Record<string, string | undefined> } }
).process?.env;
const isProduction = processEnv?.NODE_ENV === "production";

// 設定 API Base URL
// 優先使用環境變數 NUXT_PUBLIC_API_BASE
// 如果沒有設定，開發環境使用 8082（與 compose 的 API 埠一致），生產環境使用正式網址
// 注意：frontend dev 使用 8080，不可與 apiBase 同埠，否則會拿到 Nuxt 的 HTML 而非 API JSON
const apiBase =
    processEnv?.NUXT_PUBLIC_API_BASE ||
    (isProduction ? "https://firestar.com.tw/api" : "http://localhost:8082");

console.log("========== apiBase ==========", apiBase);
export default defineNuxtConfig({
    modules: [
        "@nuxt/eslint",
        "@nuxt/image",
        "@nuxt/ui",
        "@vueuse/nuxt",
        "@nuxtjs/google-fonts",
    ],

    // 設定基礎路徑：開發時為 /，生產環境為 /admin/ㄋ
    app: {
        baseURL: isProduction ? "/" : "/"
    },

    build: {
        transpile: ['entities']
    },

    // @nuxt/icon 預設使用 /api/_nuxt_icon，會與 Nginx 轉給後端的 /api 衝突導致 404。
    // 改為 /_nuxt_icon，讓 icon 請求由 Nuxt（location /）處理。
    icon: {
        localApiEndpoint: "/_nuxt_icon"
    },

    devtools: {
        enabled: true
    },

    css: ["~/assets/css/main.css"],

    // 前後端分離：透過環境變數或預設的 API Base URL 呼叫後端
    runtimeConfig: {
        public: {
            apiBase,
            uploadPath: "/upload",
            // 正規網域（不含 www）。www / apex 並存會被搜尋引擎當成重複頁。
            siteUrl: "https://firestar.com.tw"
        }
    },

    compatibilityDate: "2025-01-15",

    // 開發伺服器配置（設定顯示的 URL）
    devServer: {
        port: 8080,
        url: "http://localhost:8080"
    },

    // Vite 配置（Docker 環境中的 HMR 支援）
    vite: {
        server: {
            hmr: {
                host: "localhost",
            },
            watch: {
                usePolling: true, // Docker 環境中需要輪詢來檢測文件變更
                interval: 100,
            },
        },
        plugins: [
            tailwindcss(),
        ],
    },

    // /api 轉到後端：devProxy 給 nuxt dev；routeRules 給 build/preview/正式 Node
    nitro: {
        devProxy: {
            "/api": {
                target: apiBase,
                changeOrigin: true
            }
        },
        routeRules: {
            "/api/**": { proxy: `${apiBase}/**` }
        }
    },

    eslint: {
        config: {
            stylistic: {
                commaDangle: "never",
                braceStyle: "1tbs",
                quotes: "double"
            }
        }
    },

    image: {
        // 圖片優化配置
        quality: 80,
        format: ["webp"],
        screens: {
            xs: 320,
            sm: 640,
            md: 768,
            lg: 1024,
            xl: 1280,
            xxl: 1536
        },
        // Nuxt Image 目前僅支援 ipx 等動態 provider，static 不是有效值
        // 若要完全靜態化，請改用原生 <img> 引用 public/ 下的檔案
        provider: "ipx"
    },

    googleFonts: {
        families: {
            "Noto+Sans+TC": true,
        },
        display: "swap",
        preconnect: true,
        preload: true
    },
});