// https://nuxt.com/docs/api/configuration/nuxt-config

// 判斷是否為生產環境（generate/build）
const processEnv = (
    globalThis as { process?: { env?: Record<string, string | undefined> } }
).process?.env;
const isProduction = processEnv?.NODE_ENV === "production";

// 設定 API Base URL
// 優先使用環境變數 NUXT_PUBLIC_API_BASE
// 如果沒有設定，開發環境使用 localhost，生產環境使用正式網址
// 注意：執行 generate 時，Nuxt 會自動設定 NODE_ENV=production
const apiBase =
    processEnv?.NUXT_PUBLIC_API_BASE ||
    (isProduction ? "https://firestar.com.tw/api" : "http://localhost:8082");

console.log("========== apiBase ==========", apiBase);
export default defineNuxtConfig({
    modules: [
      "@nuxt/eslint",
      "@nuxt/ui",
      "@nuxt/image",
      "@vueuse/nuxt",
      "nuxt-tiptap-editor",
      "@vite-pwa/nuxt",
      "nuxt-color-picker"
    ],

    ssr: false, // 禁用 SSR，只使用客戶端渲染

    // 設定基礎路徑：開發時為 /，生產環境為 /admin/
    app: {
        baseURL: isProduction ? "/admin/" : "/"
    },

    devtools: {
        enabled: true
    },

    css: ["~/assets/css/main.css"],

    // 前後端分離：透過環境變數或預設的 API Base URL 呼叫後端
    runtimeConfig: {
        public: {
            apiBase
        }
    },

    compatibilityDate: "2025-01-15",

    // 開發時：composables 目錄有新增/刪除/變更時重啟 dev server，讓 auto-import 重新掃描
    watch: ["composables"],

    // 開發伺服器配置（port 為實際監聽埠，url 為顯示／回調用）
    devServer: {
        port: 8081,
        url: "http://localhost:8081"
    },

    // Vite 配置（Docker 環境中的 HMR 支援）
    vite: {
        server: {
            hmr: {
                host: "localhost",
            },
            watch: {
                usePolling: true, // Docker 環境中需要輪詢來檢測文件變更
                interval: 200,
            },
        },
    },

    // 開發時將 /api 代理到後端（避免拿到 Nuxt 的 HTML）
    nitro: {
        devProxy: {
            "/api": {
                target: apiBase,
                changeOrigin: true
            }
        },
        // 靜態生成時預渲染圖片路徑（當 ssr: false 時需要）
        prerender: {
            routes: isProduction ? ["/_ipx/q_80/images/logo.svg"] : []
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

    tiptap: {
        prefix: "Tiptap" //prefix for Tiptap imports, composables not included
    },

    // PWA 設定
    pwa: {
        registerType: "autoUpdate",
        manifest: {
            name: "專案文件瀏覽器",
            short_name: "文件",
            description: "離線瀏覽專案文件",
            theme_color: "#ffffff",
            icons: [
                {
                    src: "/favicon.ico",
                    sizes: "64x64 32x32 24x24 16x16",
                    type: "image/x-icon"
                }
            ]
        },
        workbox: {
            // 開發時 dev-sw-dist 僅含 sw.js / workbox-*.js（被 ignore），
            // 使用空陣列避免 "glob doesn't match any files" 警告；正式 build 時會用預設 precache
            globPatterns: isProduction ? ["**/*.{js,css,html,png,svg,ico}"] : [],
            runtimeCaching: [
                {
                    urlPattern: /^https:\/\/.*\.(?:png|jpg|jpeg|svg|gif|webp)$/,
                    handler: "CacheFirst",
                    options: {
                        cacheName: "images-cache",
                        expiration: {
                            maxEntries: 50,
                            maxAgeSeconds: 60 * 60 * 24 * 30 // 30 天
                        }
                    }
                }
            ]
        },
        devOptions: {
            enabled: true,
            type: "module"
        }
    }
});