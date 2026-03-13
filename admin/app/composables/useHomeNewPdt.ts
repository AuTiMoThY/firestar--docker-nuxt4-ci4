export interface HomeNewPdtItem {
    id: number;
    product_id: number;
    pic: string;
    sort_order: number;
    style_num?: string;
    name_tw?: string;
    name_en?: string;
    pic_url?: string | null;
    main_color_pic_url?: string | null;
}

export const useHomeNewPdt = () => {
    const { public: runtimePublic } = useRuntimeConfig();
    const apiBase = runtimePublic.apiBase as string;
    const toast = useToast();
    const loading = ref(false);

    const fetchList = async (): Promise<HomeNewPdtItem[]> => {
        loading.value = true;
        try {
            const res = await $fetch<{
                success: boolean;
                data?: HomeNewPdtItem[];
                message?: string;
            }>(`${apiBase}/home-new-pdt/get`, {
                method: "GET",
                credentials: "include"
            });
            if (res?.success && Array.isArray(res.data)) return res.data;
            toast.add({ title: res?.message || "取得首頁最新商品失敗", color: "error" });
            return [];
        } catch (e: unknown) {
            const err = e as { data?: { message?: string }; message?: string };
            toast.add({
                title:
                    err?.data?.message ||
                    err?.message ||
                    "取得首頁最新商品失敗",
                color: "error"
            });
            return [];
        } finally {
            loading.value = false;
        }
    };

    const updateItem = async (payload: {
        id: number;
        product_id?: number;
        pic?: string;
    }): Promise<boolean> => {
        try {
            const res = await $fetch<{ success: boolean; message?: string }>(
                `${apiBase}/home-new-pdt/update`,
                {
                    method: "POST",
                    credentials: "include",
                    body: payload
                }
            );
            if (res?.success) {
                toast.add({ title: "更新成功", color: "success" });
                return true;
            }
            toast.add({ title: res?.message || "更新失敗", color: "error" });
            return false;
        } catch (e: unknown) {
            const err = e as { data?: { message?: string }; message?: string };
            toast.add({
                title: err?.data?.message || err?.message || "更新失敗",
                color: "error"
            });
            return false;
        }
    };

    const uploadImage = async (
        file: File
    ): Promise<{ url: string; filename: string } | null> => {
        const form = new FormData();
        form.append("image", file);
        try {
            const res = await $fetch<{
                success: boolean;
                url?: string;
                filename?: string;
                message?: string;
            }>(`${apiBase}/upload/home-new-pdt`, {
                method: "POST",
                credentials: "include",
                body: form
            });
            if (res?.success && res.url && res.filename) {
                return { url: res.url, filename: res.filename };
            }
            toast.add({ title: res?.message || "上傳失敗", color: "error" });
            return null;
        } catch (e: unknown) {
            const err = e as { data?: { message?: string }; message?: string };
            toast.add({
                title: err?.data?.message || err?.message || "上傳失敗",
                color: "error"
            });
            return null;
        }
    };

    return {
        loading,
        fetchList,
        updateItem,
        uploadImage
    };
};

