import {
    applyScrollRestore,
    getScrollY,
    lockScrollPosition,
    saveScrollPosition
} from "~/utils/scrollRestore";

export type PageScrollRestoreOptions = {
    /** 列表內容已載入且可還原捲動 */
    isContentReady?: () => boolean;
};

/**
 * 在列表頁記錄捲動位置，離開後再進入（KeepAlive 或上一頁）時還原。
 */
export function usePageScrollRestore(options?: PageScrollRestoreOptions) {
    const route = useRoute();
    const nuxtApp = useNuxtApp();
    const shouldRestoreOnActivate = ref(false);

    function saveScroll() {
        saveScrollPosition(route.path, getScrollY());
    }

    function saveScrollLocked() {
        lockScrollPosition(route.path, getScrollY());
    }

    function restoreScroll() {
        void applyScrollRestore(route.path, {
            nuxtApp,
            isContentReady: options?.isContentReady
        });
    }

    const saveScrollThrottled = useThrottleFn(saveScroll, 100);

    useEventListener(window, "scroll", saveScrollThrottled, { passive: true });

    onBeforeRouteLeave(() => {
        saveScrollLocked();
        shouldRestoreOnActivate.value = true;
    });

    onDeactivated(() => {
        saveScrollLocked();
        shouldRestoreOnActivate.value = true;
    });

    onActivated(() => {
        if (!shouldRestoreOnActivate.value) return;
        shouldRestoreOnActivate.value = false;
        restoreScroll();
    });

    return { saveScroll: saveScrollLocked };
}
