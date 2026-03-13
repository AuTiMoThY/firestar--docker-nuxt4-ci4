import type { Ref } from "vue";

export interface NewProductItem {
    id: number;
    series_id: number;
    product_id: number;
    sort_order: number;
    style_num: string;
    name_tw: string;
    name_en: string;
    main_color_pic_url?: string | null;
}

export const SERIES_OPTIONS = [
    { value: 1, label: "男性系列" },
    { value: 2, label: "女性系列" },
    { value: 3, label: "高爾夫系列" }
] as const;

export const useAppNewProducts = () => {
    const { public: runtimePublic } = useRuntimeConfig();
    const apiBase = runtimePublic.apiBase;
    const toast = useToast();
    const loading = ref(false);
    const updateLoading = ref(false);

    const fetchList = async (seriesId: number): Promise<NewProductItem[]> => {
        loading.value = true;
        try {
            const res = await $fetch<{
                success: boolean;
                data?: NewProductItem[];
                message?: string;
            }>(`${apiBase}/new-products/get?series_id=${seriesId}`, {
                method: "GET",
                credentials: "include"
            });
            if (res?.success && Array.isArray(res.data)) return res.data;
            toast.add({ title: res?.message || "取得列表失敗", color: "error" });
            return [];
        } catch (error: unknown) {
            const err = error as { data?: { message?: string }; message?: string };
            const msg = err?.data?.message || err?.message || "取得列表失敗";
            toast.add({ title: msg, color: "error" });
            return [];
        } finally {
            loading.value = false;
        }
    };

    const updateList = async (
        seriesId: number,
        productIds: number[]
    ): Promise<boolean> => {
        updateLoading.value = true;
        try {
            const res = await $fetch<{
                success: boolean;
                message?: string;
            }>(`${apiBase}/new-products/update`, {
                method: "POST",
                credentials: "include",
                body: { series_id: seriesId, product_ids: productIds }
            });
            if (res?.success) {
                toast.add({ title: "儲存成功", color: "success" });
                return true;
            }
            toast.add({ title: res?.message || "儲存失敗", color: "error" });
            return false;
        } catch (error: unknown) {
            const err = error as { data?: { message?: string }; message?: string };
            const msg = err?.data?.message || err?.message || "儲存失敗";
            toast.add({ title: msg, color: "error" });
            return false;
        } finally {
            updateLoading.value = false;
        }
    };

    return {
        loading,
        updateLoading,
        fetchList,
        updateList,
        SERIES_OPTIONS
    };
};
