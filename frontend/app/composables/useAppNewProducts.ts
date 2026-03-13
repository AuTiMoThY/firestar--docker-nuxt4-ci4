import type { MaybeRefOrGetter } from "vue";
import { toValue } from "vue";

export interface NewProductItem {
    id: number;
    series_id: number;
    product_id: number;
    sort_order: number;
    style_num: string;
    name_tw: string;
    name_en: string;
    main_color_pic_url?: string | null;
    size?: string | null;
    price?: number | null;
}
type DataResponse = {
    success: boolean;
    data: NewProductItem[] | null;
    message?: string;
};

/** seriesId 可傳 number 或 Ref/ComputedRef，傳 ref 時切換路由會自動重新請求 */
export const useAppNewProducts = (seriesId: MaybeRefOrGetter<number>) => {
    const { public: runtimePublic } = useRuntimeConfig();
    const apiBase = runtimePublic.apiBase as string;
    const id = computed(() => toValue(seriesId));

    const { data: newProductsData, pending: loading } = useAsyncData<DataResponse>(
        () => `new-products-${id.value}`,
        () =>
            $fetch<DataResponse>(`${apiBase}/new-products/get?series_id=${id.value}`).catch(() => ({
                success: false,
                data: null
            }))
    );

    const data = computed(() => {
        const res = newProductsData.value;
        if (res == null) return null;
        if (!res.success || !Array.isArray(res.data)) return [];
        return res.data.filter(Boolean);
    });

    return {
        data,
        loading
    };
}