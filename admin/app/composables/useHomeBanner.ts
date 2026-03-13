import type { Ref } from "vue";

/** 連結類型：空=無、product=商品、custom=自訂 */
export type BannerLinkType = "" | "product" | "custom";

export interface BannerItem {
    id: number;
    position: number;
    pic: string;
    pic_m: string;
    sort_order: number;
    link_type?: BannerLinkType;
    link_product_id?: number;
    link_url?: string;
    pic_url?: string;
    pic_m_url?: string;
}

export const BANNER_POSITION_TOP = 1;
export const BANNER_POSITION_BOTTOM = 2;

export const useHomeBanner = () => {
    const { public: runtimePublic } = useRuntimeConfig();
    const apiBase = runtimePublic.apiBase as string;
    const toast = useToast();
    const loading = ref(false);

    const fetchByPosition = async (position: number): Promise<BannerItem[]> => {
        loading.value = true;
        try {
            const res = await $fetch<{ success: boolean; data?: BannerItem[]; message?: string }>(
                `${apiBase}/home-banner/get?position=${position}`,
                { method: "GET", credentials: "include" }
            );
            if (res?.success && Array.isArray(res.data)) return res.data;
            toast.add({ title: res?.message || "取得橫幅失敗", color: "error" });
            return [];
        } catch (e: unknown) {
            const err = e as { data?: { message?: string }; message?: string };
            toast.add({ title: err?.data?.message || err?.message || "取得橫幅失敗", color: "error" });
            return [];
        } finally {
            loading.value = false;
        }
    };

    const add = async (payload: {
        position: number;
        pic: string;
        pic_m: string;
        sort_order?: number;
        link_type?: BannerLinkType;
        link_product_id?: number;
        link_url?: string;
    }): Promise<number | null> => {
        try {
            const res = await $fetch<{ success: boolean; id?: number; message?: string }>(
                `${apiBase}/home-banner/add`,
                {
                    method: "POST",
                    credentials: "include",
                    body: {
                        ...payload,
                        sort_order: payload.sort_order ?? 0,
                        link_type: payload.link_type ?? "",
                        link_product_id: payload.link_product_id ?? 0,
                        link_url: payload.link_url ?? ""
                    }
                }
            );
            if (res?.success && res.id) return res.id;
            toast.add({ title: res?.message || "新增失敗", color: "error" });
            return null;
        } catch (e: unknown) {
            const err = e as { data?: { message?: string }; message?: string };
            toast.add({ title: err?.data?.message || err?.message || "新增失敗", color: "error" });
            return null;
        }
    };

    const update = async (payload: {
        id: number;
        pic?: string;
        pic_m?: string;
        sort_order?: number;
        link_type?: BannerLinkType;
        link_product_id?: number;
        link_url?: string;
    }): Promise<boolean> => {
        try {
            const res = await $fetch<{ success: boolean; message?: string }>(
                `${apiBase}/home-banner/update`,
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
                `${apiBase}/home-banner/delete`,
                { method: "POST", credentials: "include", body: { id } }
            );
            if (res?.success) {
                toast.add({ title: "刪除成功", color: "success" });
                return true;
            }
            toast.add({ title: res?.message || "刪除失敗", color: "error" });
            return false;
        } catch (e: unknown) {
            const err = e as { data?: { message?: string }; message?: string };
            toast.add({ title: err?.data?.message || err?.message || "刪除失敗", color: "error" });
            return false;
        }
    };

    const updateSortOrder = async (ids: number[]): Promise<boolean> => {
        try {
            const res = await $fetch<{ success: boolean; message?: string }>(
                `${apiBase}/home-banner/update-sort-order`,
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

    const uploadBanner = async (file: File): Promise<{ url: string; filename: string } | null> => {
        const form = new FormData();
        form.append("image", file);
        try {
            const res = await $fetch<{ success: boolean; url?: string; filename?: string; message?: string }>(
                `${apiBase}/upload/banner`,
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
        fetchByPosition,
        add,
        update,
        remove,
        updateSortOrder,
        uploadBanner
    };
};
