import {
    applyScrollRestore,
    markScrollRestorePending
} from "~/utils/scrollRestore";

const LIST_PATH_PREFIXES = ["/products-category/", "/new-products/"];

function isListPath(path: string) {
    return LIST_PATH_PREFIXES.some((prefix) => path.startsWith(prefix));
}

/**
 * 偵測「上一頁」回到列表時還原捲動。
 */
export default defineNuxtPlugin((nuxtApp) => {
    if (import.meta.client) {
        history.scrollRestoration = "manual";
    }

    const router = useRouter();
    let historyPosition = (window.history.state?.position as number | undefined) ?? 0;
    let isPopState = false;
    let shouldRestoreAfterNav = false;

    window.addEventListener("popstate", () => {
        isPopState = true;
    });

    router.beforeEach((to) => {
        const pos = (window.history.state?.position as number | undefined) ?? 0;
        const isBack = isPopState || pos < historyPosition;
        isPopState = false;
        historyPosition = pos;
        shouldRestoreAfterNav = false;

        if (isBack && isListPath(to.path)) {
            markScrollRestorePending(to.path);
            shouldRestoreAfterNav = true;
        }
    });

    router.afterEach((to) => {
        if (!shouldRestoreAfterNav) return;
        shouldRestoreAfterNav = false;
        if (!isListPath(to.path)) return;
        void applyScrollRestore(to.path, { nuxtApp });
    });
});
