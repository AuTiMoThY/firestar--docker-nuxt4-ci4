import type { MaybeRefOrGetter } from "vue";
import { toValue } from "vue";

export interface ProductListItem {
    id: number;
    style_num: string;
    name_tw: string;
    name_en: string;
    main_color_pic?: string | null;
    main_color_pic_url?: string | null;
    [key: string]: unknown;
    size?: string | null;
    price?: number | null;
}

type DataResponse = {
    success: boolean;
    data: { list: ProductListItem[]; total: number } | null;
    message?: string;
};

/**
 * 依分類 ID 取得商品列表
 * @param categoryId 分類 ID（可為 ref/computed）
 */
export const useAppProductsList = (categoryId: MaybeRefOrGetter<number | null | undefined>) => {
    const { public: runtimePublic } = useRuntimeConfig();
    const apiBase = runtimePublic.apiBase as string;
    const id = computed(() => toValue(categoryId));

    const { data: productsData, pending: loading } = useAsyncData<DataResponse>(
        () => `products-by-category-${id.value ?? "none"}`,
        () => {
            const cid = id.value;
            if (cid == null || cid === 0) {
                return Promise.resolve({ success: false, data: null });
            }
            return $fetch<DataResponse>(
                `${apiBase}/products/get-by-category-id?category_id=${cid}`
            ).catch(() => ({ success: false, data: null }));
        },
        { watch: [id] }
    );

    const list = computed(() => {
        const res = productsData.value;
        if (res == null || !res.success || !res.data?.list) return [];
        return res.data.list;
    });

    const total = computed(() => {
        const res = productsData.value;
        if (res == null || !res.success || res.data == null) return 0;
        return res.data.total;
    });

    /** 僅在尚無快取資料時視為載入中，避免返回列表時短暫顯示「載入中」 */
    const isLoading = computed(() => loading.value && list.value.length === 0);

    return {
        data: list,
        total,
        loading: isLoading
    };
};
