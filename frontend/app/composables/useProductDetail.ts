import type { MaybeRefOrGetter } from "vue";
import { toValue } from "vue";

export interface ProductColorItem {
    color_id: number;
    color_pic: string;
    color_pic_url?: string | null;
    /** 顏色編號（來自顏色主檔），用於款號與顯示 */
    c_no?: string | null;
    c_name?: string | null;
    /** 色票圖（pdt_color.c_pic），用於顏色選單顯示 */
    c_pic?: string | null;
    c_pic_url?: string | null;
}

export interface ProductLabelItem {
    id: number;
    name: string;
    pic: string;
    pic_url?: string;
}

export interface ProductDetailItem {
    id: number;
    year?: number | string | null;
    style_num: string;
    main_color?: number | null;
    main_color_pic?: string | null;
    main_color_pic_url?: string | null;
    category_id: string;
    name_tw: string;
    name_en: string;
    color: string;
    color_arr?: ProductColorItem[];
    label: string;
    label_arr?: ProductLabelItem[];
    price: string;
    size: string;
    description: string;
    version: string;
    ingredient: string;
    washing: string;
    other: string;
    content: string;
    sort: number;
    created_at?: string;
    updated_at?: string;
}

type ApiResponse = {
    success: boolean;
    data: ProductDetailItem | null;
    message?: string;
};

/**
 * 依商品 ID 取得單筆商品詳情（供前台產品內容頁使用）
 * @param productId 商品 ID（可為 ref/computed）
 */
export const useProductDetail = (productId: MaybeRefOrGetter<number | string | null | undefined>) => {
    const { public: runtimePublic } = useRuntimeConfig();
    const apiBase = runtimePublic.apiBase as string;
    const id = computed(() => {
        const v = toValue(productId);
        if (v == null || v === "") return null;
        const n = Number(v);
        return Number.isNaN(n) ? null : n;
    });

    const { data: productData, pending: loading } = useAsyncData<ApiResponse>(
        () => `product-detail-${id.value ?? "none"}`,
        () => {
            const pid = id.value;
            if (pid == null) {
                return Promise.resolve({ success: false, data: null });
            }
            return $fetch<ApiResponse>(`${apiBase}/products/get-by-id?id=${pid}`).catch(() => ({
                success: false,
                data: null
            }));
        },
        { watch: [id] }
    );

    const product = computed<ProductDetailItem | null>(() => {
        const res = productData.value;
        if (res == null || !res.success || !res.data) return null;
        return res.data;
    });

    return {
        product,
        loading
    };
};
