export interface PageSizeOption {
    label: string;
    value: number;
}

const DEFAULT_PAGE_SIZE_OPTIONS: PageSizeOption[] = [
    { label: "10", value: 10 },
    { label: "20", value: 20 },
    { label: "50", value: 50 },
    { label: "100", value: 100 }
];

export interface UsePaginationOptions {
    /** 預設每頁筆數 */
    pageSize?: number;
    /** 每頁筆數選項 */
    pageSizeOptions?: PageSizeOption[];
}

/**
 * 前端分頁 composable
 * @param sourceData 來源資料（會依 page、pageSize 進行 slice）
 * @param options 選項
 */
export function usePagination<T>(
    sourceData: Ref<T[] | null | undefined>,
    options?: UsePaginationOptions
) {
    const pageSizeOptions =
        options?.pageSizeOptions ?? DEFAULT_PAGE_SIZE_OPTIONS;

    /** 頁碼（1-based） */
    const page = ref(1);
    /** 每頁筆數 */
    const pageSize = ref(options?.pageSize ?? 10);

    /** 每頁筆數選項（供 USelectMenu 綁定，與 pageSize 同步） */
    const selectedPageSize = computed({
        get: () =>
            pageSizeOptions.find((o) => o.value === pageSize.value) ??
            pageSizeOptions[0],
        set: (v: PageSizeOption | null) => {
            if (v?.value) {
                pageSize.value = v.value;
            }
        }
    });

    /** 總筆數 */
    const totalItems = computed(() => (sourceData.value ?? []).length);

    /** 目前頁次要顯示的資料（前端分頁） */
    const paginatedData = computed(() => {
        const list = sourceData.value ?? [];
        const start = (page.value - 1) * pageSize.value;
        return list.slice(start, start + pageSize.value);
    });

    /** 目前顯示範圍文字（例：1–10 / 共 25 筆） */
    const rangeText = computed(() => {
        const total = totalItems.value;
        if (total === 0) return "0 筆";
        const start = (page.value - 1) * pageSize.value + 1;
        const end = Math.min(page.value * pageSize.value, total);
        return `${start}–${end} / 共 ${total} 筆`;
    });

    /** 回到第一頁（篩選變更時呼叫） */
    const resetPage = () => {
        page.value = 1;
    };

    /** 資料筆數或每頁筆數變更時，若目前頁超出範圍則回到最後一頁 */
    watch(
        [totalItems, pageSize],
        () => {
            const maxPage = Math.max(
                1,
                Math.ceil(totalItems.value / pageSize.value)
            );
            if (page.value > maxPage) {
                page.value = maxPage;
            }
        },
        { immediate: false }
    );

    return {
        page,
        pageSize,
        pageSizeOptions,
        selectedPageSize,
        totalItems,
        paginatedData,
        rangeText,
        resetPage
    };
}
