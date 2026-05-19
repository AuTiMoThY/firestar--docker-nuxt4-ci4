/** sessionStorage：標記即將以「上一頁」回到的列表路徑 */
export const SCROLL_RESTORE_PENDING_KEY = "scroll-restore-pending";

let isRestoringScroll = false;
let restoreInProgressPath: string | null = null;

export function getScrollStorageKey(path: string): string {
    const normalized = path.replace(/\/$/, "") || "/";
    return `scroll:${normalized}`;
}

function getLockedScrollKey(path: string): string {
    const normalized = path.replace(/\/$/, "") || "/";
    return `scroll-locked:${normalized}`;
}

export function getScrollY(): number {
    return (
        window.scrollY ||
        document.documentElement.scrollTop ||
        document.body.scrollTop ||
        0
    );
}

export function setScrollY(y: number) {
    window.scrollTo({ top: y, left: 0, behavior: "auto" });
    document.documentElement.scrollTop = y;
    document.body.scrollTop = y;
}

export function saveScrollPosition(path: string, y: number) {
    if (!import.meta.client || isRestoringScroll) return;
    sessionStorage.setItem(getScrollStorageKey(path), String(Math.max(0, Math.round(y))));
}

/** 離開列表時鎖定目標捲動值，避免還原過程中被 scroll 事件覆寫 */
export function lockScrollPosition(path: string, y: number) {
    if (!import.meta.client) return;
    const rounded = Math.max(0, Math.round(y));
    sessionStorage.setItem(getLockedScrollKey(path), String(rounded));
    sessionStorage.setItem(getScrollStorageKey(path), String(rounded));
}

export function readLockedScrollPosition(path: string): number | null {
    if (!import.meta.client) return null;
    const raw = sessionStorage.getItem(getLockedScrollKey(path));
    if (raw == null) return null;
    const y = Number(raw);
    return Number.isNaN(y) || y <= 0 ? null : y;
}

export function clearLockedScrollPosition(path: string) {
    if (!import.meta.client) return;
    sessionStorage.removeItem(getLockedScrollKey(path));
}

export function readScrollPosition(path: string): number | null {
    return readLockedScrollPosition(path) ?? readScrollPositionFromStorage(path);
}

function readScrollPositionFromStorage(path: string): number | null {
    if (!import.meta.client) return null;
    const keys = [
        getScrollStorageKey(path),
        getScrollStorageKey(path.endsWith("/") ? path.slice(0, -1) : `${path}/`)
    ];
    for (const key of keys) {
        const raw = sessionStorage.getItem(key);
        if (raw == null) continue;
        const y = Number(raw);
        if (!Number.isNaN(y) && y > 0) return y;
    }
    return null;
}

export function markScrollRestorePending(path: string) {
    if (!import.meta.client) return;
    sessionStorage.setItem(SCROLL_RESTORE_PENDING_KEY, getScrollStorageKey(path));
}

export function consumeScrollRestorePending(path: string): boolean {
    if (!import.meta.client) return false;
    const pending = sessionStorage.getItem(SCROLL_RESTORE_PENDING_KEY);
    const key = getScrollStorageKey(path);
    if (pending !== key) return false;
    sessionStorage.removeItem(SCROLL_RESTORE_PENDING_KEY);
    return true;
}

function getListItemSelector(path: string): string | null {
    if (path.startsWith("/products-category/")) return ".products-list .products-item";
    if (path.startsWith("/new-products/")) return ".new-products-list .new-products-item";
    return null;
}

async function waitUntil(
    predicate: () => boolean,
    timeoutMs = 8000,
    intervalMs = 50
): Promise<boolean> {
    const start = Date.now();
    while (Date.now() - start < timeoutMs) {
        if (predicate()) return true;
        await new Promise((r) => setTimeout(r, intervalMs));
    }
    return false;
}

function canScrollTo(targetY: number): boolean {
    const maxScroll = document.documentElement.scrollHeight - window.innerHeight;
    return maxScroll >= targetY - 20;
}

export type ScrollRestoreOptions = {
    nuxtApp?: ReturnType<typeof useNuxtApp>;
    /** 列表資料已就緒（例如 !loading && 有商品） */
    isContentReady?: () => boolean;
};

/**
 * 等列表 DOM 與高度足夠後再還原，避免 production 先 scrollTo 再被版面重算打回頂端。
 */
export async function applyScrollRestore(path: string, options?: ScrollRestoreOptions) {
    const targetY = readLockedScrollPosition(path) ?? readScrollPositionFromStorage(path);
    if (targetY == null) return;
    if (restoreInProgressPath === path) return;

    restoreInProgressPath = path;
    isRestoringScroll = true;
    const listSelector = getListItemSelector(path);

    const isReady = () => {
        if (options?.isContentReady && !options.isContentReady()) return false;
        if (listSelector && !document.querySelector(listSelector)) return false;
        return canScrollTo(targetY);
    };

    const runRestore = async () => {
        await waitUntil(isReady, 8000, 50);

        for (let attempt = 0; attempt < 25; attempt++) {
            if (!canScrollTo(targetY)) {
                await new Promise((r) => setTimeout(r, 80));
                continue;
            }
            setScrollY(targetY);
            if (Math.abs(getScrollY() - targetY) < 40) break;
            await new Promise((r) => setTimeout(r, 80));
        }

        saveScrollPosition(path, getScrollY());
        clearLockedScrollPosition(path);
        setTimeout(() => {
            isRestoringScroll = false;
            restoreInProgressPath = null;
        }, 400);
    };

    void runRestore();

    if (options?.nuxtApp) {
        options.nuxtApp.hooks.hookOnce("page:loading:end", () => {
            void runRestore();
        });
        options.nuxtApp.hooks.hookOnce("page:transition:finish", () => {
            void runRestore();
        });
    }
}
