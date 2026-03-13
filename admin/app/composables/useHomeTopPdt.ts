export interface HomeTopPdtItem {
    id: number;
    product_id: number;
    sort_order: number;
    custom_pic: string;
    style_num?: string;
    name_tw?: string;
    name_en?: string;
    pic_url?: string | null;
}

export const HomeTopPdt_MAX = 4;

export const useHomeTopPdt = () => {
    const { public: runtimePublic } = useRuntimeConfig();
    const apiBase = runtimePublic.apiBase as string;
    const toast = useToast();
    const loading = ref(false);

    const fetchList = async (): Promise<HomeTopPdtItem[]> => {
        loading.value = true;
        try {
            const res = await $fetch<{
                success: boolean;
                data?: HomeTopPdtItem[];
                message?: string;
            }>(`${apiBase}/home-top-pdt/get`, {
                method: "GET",
                credentials: "include"
            });
            if (res?.success && Array.isArray(res.data)) return res.data;
            toast.add({ title: res?.message || "取得精選商品失敗", color: "error" });
            return [];
        } catch (e: unknown) {
            const err = e as { data?: { message?: string }; message?: string };
            toast.add({
                title: err?.data?.message || err?.message || "取得精選商品失敗",
                color: "error"
            });
            return [];
        } finally {
            loading.value = false;
        }
    };

    const add = async (productId: number, customPic = ""): Promise<boolean> => {
        try {
            const res = await $fetch<{ success: boolean; message?: string }>(
                `${apiBase}/home-top-pdt/add`,
                {
                    method: "POST",
                    credentials: "include",
                    body: { product_id: productId, custom_pic: customPic }
                }
            );
            if (res?.success) {
                toast.add({ title: "已加入精選", color: "success" });
                return true;
            }
            toast.add({ title: res?.message || "加入失敗", color: "error" });
            return false;
        } catch (e: unknown) {
            const err = e as { data?: { message?: string }; message?: string };
            toast.add({ title: err?.data?.message || err?.message || "加入失敗", color: "error" });
            return false;
        }
    };

    const update = async (payload: {
        id: number;
        custom_pic?: string;
        sort_order?: number;
    }): Promise<boolean> => {
        try {
            const res = await $fetch<{ success: boolean; message?: string }>(
                `${apiBase}/home-top-pdt/update`,
                { method: "POST", credentials: "include", body: payload }
            );
            if (res?.success) {
                toast.add({ title: "更新成功", color: "success" });
                return true;
            }
            toast.add({ title: res?.message || "更新失敗", color: "error" });
            return false;
        } catch (e: unknown) {
            const err = e as { data?: { message?: string }; message?: string };
            toast.add({ title: err?.data?.message || err?.message || "更新失敗", color: "error" });
            return false;
        }
    };

    const remove = async (id: number): Promise<boolean> => {
        try {
            const res = await $fetch<{ success: boolean; message?: string }>(
                `${apiBase}/home-top-pdt/delete`,
                { method: "POST", credentials: "include", body: { id } }
            );
            if (res?.success) {
                toast.add({ title: "已移除", color: "success" });
                return true;
            }
            toast.add({ title: res?.message || "移除失敗", color: "error" });
            return false;
        } catch (e: unknown) {
            const err = e as { data?: { message?: string }; message?: string };
            toast.add({ title: err?.data?.message || err?.message || "移除失敗", color: "error" });
            return false;
        }
    };

    const updateSortOrder = async (ids: number[]): Promise<boolean> => {
        try {
            const res = await $fetch<{ success: boolean; message?: string }>(
                `${apiBase}/home-top-pdt/update-sort-order`,
                {
                    method: "POST",
                    credentials: "include",
                    body: { ids }
                }
            );
            if (res?.success) {
                toast.add({ title: "排序已更新", color: "success" });
                return true;
            }
            toast.add({ title: res?.message || "排序更新失敗", color: "error" });
            return false;
        } catch (e: unknown) {
            const err = e as { data?: { message?: string }; message?: string };
            toast.add({
                title: err?.data?.message || err?.message || "排序更新失敗",
                color: "error"
            });
            return false;
        }
    };

    const uploadImage = async (file: File): Promise<{ url: string; filename: string } | null> => {
        const form = new FormData();
        form.append("image", file);
        try {
            const res = await $fetch<{ success: boolean; url?: string; filename?: string; message?: string }>(
                `${apiBase}/upload/featured`,
                {
                    method: "POST",
                    credentials: "include",
                    body: form
                }
            );
            if (res?.success && res.url && res.filename) {
                return { url: res.url, filename: res.filename };
            }
            toast.add({ title: res?.message || "上傳失敗", color: "error" });
            return null;
        } catch (e: unknown) {
            const err = e as { data?: { message?: string }; message?: string };
            toast.add({ title: err?.data?.message || err?.message || "上傳失敗", color: "error" });
            return null;
        }
    };

    return {
        loading,
        fetchList,
        add,
        update,
        remove,
        updateSortOrder,
        uploadImage
    };
};
