/**
 * 瀏覽器走同源 /api（正式機 Nginx 或 Nitro proxy），SSR 才打完整後端網址。
 * 避免 localhost preview 直連 firestar.com.tw/api 被 CORS 擋下，頁面看起來像沒內容。
 */
export function useApiBase() {
    const { public: runtimePublic } = useRuntimeConfig();
    if (import.meta.client) {
        return "/api";
    }
    return runtimePublic.apiBase as string;
}
