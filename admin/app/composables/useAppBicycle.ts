export interface BicycleCategoryItem {
    id: number;
    name: string;
    custom_link: string;
    sort: number;
}

export interface BicycleItem {
    id: number;
    cover: string | null;
    image: string | null;
    category_id: number;
    sort: number;
    cover_url?: string;
    image_url?: string;
}

export const useAppBicycle = () => {
    const { public: runtimePublic } = useRuntimeConfig();
    const apiBase = runtimePublic.apiBase as string;
    const toast = useToast();
    const loading = ref(false);
    const updateLoading = ref(false);

    /** 取得所有分類 */
    const fetchCategories = async (): Promise<BicycleCategoryItem[]> => {
        try {
            const res = await $fetch<{
                success: boolean;
                data?: BicycleCategoryItem[];
                message?: string;
            }>(`${apiBase}/bicycle-category/get`, {
                method: "GET",
                credentials: "include"
            });
            if (res?.success && Array.isArray(res.data)) return res.data;
            toast.add({ title: res?.message || "取得分類失敗", color: "error" });
            return [];
        } catch (e: unknown) {
            const err = e as { data?: { message?: string }; message?: string };
            toast.add({
                title: err?.data?.message || err?.message || "取得分類失敗",
                color: "error"
            });
            return [];
        }
    };

    /** 依分類取得自行車列表 */
    const fetchList = async (categoryId: number): Promise<BicycleItem[]> => {
        loading.value = true;
        try {
            const res = await $fetch<{
                success: boolean;
                data?: BicycleItem[];
                message?: string;
            }>(`${apiBase}/bicycle/get?category_id=${categoryId}`, {
                method: "GET",
                credentials: "include"
            });
            if (res?.success && Array.isArray(res.data)) return res.data;
            toast.add({ title: res?.message || "取得列表失敗", color: "error" });
            return [];
        } catch (e: unknown) {
            const err = e as { data?: { message?: string }; message?: string };
            toast.add({
                title: err?.data?.message || err?.message || "取得列表失敗",
                color: "error"
            });
            return [];
        } finally {
            loading.value = false;
        }
    };

    /** 新增分類 */
    const addCategory = async (name: string, custom_link: string, sort: number = 0): Promise<boolean> => {
        updateLoading.value = true;
        try {
            const res = await $fetch<{ success: boolean; message?: string }>(
                `${apiBase}/bicycle-category/add`,
                {
                    method: "POST",
                    credentials: "include",
                    body: { name: name.trim(), custom_link: custom_link.trim(), sort }
                }
            );
            if (res?.success) {
                toast.add({ title: "新增分類成功", color: "success" });
                return true;
            }
            toast.add({ title: res?.message || "新增分類失敗", color: "error" });
            return false;
        } catch (e: unknown) {
            const err = e as { data?: { message?: string }; message?: string };
            toast.add({
                title: err?.data?.message || err?.message || "新增分類失敗",
                color: "error"
            });
            return false;
        } finally {
            updateLoading.value = false;
        }
    };

    /** 更新分類 */
    const updateCategory = async (
        id: number,
        payload: { name?: string; custom_link?: string; sort?: number }
    ): Promise<boolean> => {
        updateLoading.value = true;
        try {
            const res = await $fetch<{ success: boolean; message?: string }>(
                `${apiBase}/bicycle-category/update`,
                {
                    method: "POST",
                    credentials: "include",
                    body: { id, ...payload }
                }
            );
            if (res?.success) {
                toast.add({ title: "更新分類成功", color: "success" });
                return true;
            }
            toast.add({ title: res?.message || "更新分類失敗", color: "error" });
            return false;
        } catch (e: unknown) {
            const err = e as { data?: { message?: string }; message?: string };
            toast.add({
                title: err?.data?.message || err?.message || "更新分類失敗",
                color: "error"
            });
            return false;
        } finally {
            updateLoading.value = false;
        }
    };

    /** 刪除分類 */
    const deleteCategory = async (id: number): Promise<boolean> => {
        updateLoading.value = true;
        try {
            const res = await $fetch<{ success: boolean; message?: string }>(
                `${apiBase}/bicycle-category/delete`,
                {
                    method: "POST",
                    credentials: "include",
                    body: { id }
                }
            );
            if (res?.success) {
                toast.add({ title: "刪除分類成功", color: "success" });
                return true;
            }
            toast.add({ title: res?.message || "刪除分類失敗", color: "error" });
            return false;
        } catch (e: unknown) {
            const err = e as { data?: { message?: string }; message?: string };
            toast.add({
                title: err?.data?.message || err?.message || "刪除分類失敗",
                color: "error"
            });
            return false;
        } finally {
            updateLoading.value = false;
        }
    };

    /** 更新分類排序（list 為依新順序的 { id, sort } 陣列） */
    const updateCategorySortOrder = async (
        list: { id: number; sort: number }[]
    ): Promise<boolean> => {
        updateLoading.value = true;
        try {
            const res = await $fetch<{ success: boolean; message?: string }>(
                `${apiBase}/bicycle-category/update-sort-order`,
                {
                    method: "POST",
                    credentials: "include",
                    body: { list }
                }
            );
            if (res?.success) {
                toast.add({ title: "排序已更新", color: "success" });
                return true;
            }
            toast.add({ title: res?.message || "更新排序失敗", color: "error" });
            return false;
        } catch (e: unknown) {
            const err = e as { data?: { message?: string }; message?: string };
            toast.add({
                title: err?.data?.message || err?.message || "更新排序失敗",
                color: "error"
            });
            return false;
        } finally {
            updateLoading.value = false;
        }
    };

    /** 新增自行車 */
    const addBicycle = async (payload: {
        category_id: number;
        cover?: string;
        image?: string;
        sort?: number;
    }): Promise<boolean> => {
        updateLoading.value = true;
        try {
            const res = await $fetch<{ success: boolean; message?: string }>(
                `${apiBase}/bicycle/add`,
                {
                    method: "POST",
                    credentials: "include",
                    body: {
                        category_id: payload.category_id,
                        cover: payload.cover ?? "",
                        image: payload.image ?? "",
                        sort: payload.sort ?? 0
                    }
                }
            );
            if (res?.success) {
                toast.add({ title: "新增成功", color: "success" });
                return true;
            }
            toast.add({ title: res?.message || "新增失敗", color: "error" });
            return false;
        } catch (e: unknown) {
            const err = e as { data?: { message?: string }; message?: string };
            toast.add({
                title: err?.data?.message || err?.message || "新增失敗",
                color: "error"
            });
            return false;
        } finally {
            updateLoading.value = false;
        }
    };

    /** 更新自行車 */
    const updateBicycle = async (payload: {
        id: number;
        category_id?: number;
        cover?: string;
        image?: string;
        sort?: number;
    }): Promise<boolean> => {
        updateLoading.value = true;
        try {
            const res = await $fetch<{ success: boolean; message?: string }>(
                `${apiBase}/bicycle/update`,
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
        } finally {
            updateLoading.value = false;
        }
    };

    /** 刪除自行車 */
    const deleteBicycle = async (id: number): Promise<boolean> => {
        updateLoading.value = true;
        try {
            const res = await $fetch<{ success: boolean; message?: string }>(
                `${apiBase}/bicycle/delete`,
                {
                    method: "POST",
                    credentials: "include",
                    body: { id }
                }
            );
            if (res?.success) {
                toast.add({ title: "刪除成功", color: "success" });
                return true;
            }
            toast.add({ title: res?.message || "刪除失敗", color: "error" });
            return false;
        } catch (e: unknown) {
            const err = e as { data?: { message?: string }; message?: string };
            toast.add({
                title: err?.data?.message || err?.message || "刪除失敗",
                color: "error"
            });
            return false;
        } finally {
            updateLoading.value = false;
        }
    };

    /** 批次更新自行車排序（list 為依新順序的 { id, sort } 陣列） */
    const updateBicycleSortOrder = async (
        list: { id: number; sort: number }[]
    ): Promise<boolean> => {
        if (!list?.length) {
            toast.add({ title: "無排序資料可更新", color: "warning" });
            return false;
        }
        updateLoading.value = true;
        try {
            const res = await $fetch<{ success: boolean; message?: string }>(
                `${apiBase}/bicycle/update-sort-order`,
                {
                    method: "POST",
                    credentials: "include",
                    headers: { "Content-Type": "application/json" },
                    body: { list }
                }
            );
            if (res?.success) {
                toast.add({ title: "排序已更新", color: "success" });
                return true;
            }
            toast.add({ title: res?.message || "更新排序失敗", color: "error" });
            return false;
        } catch (e: unknown) {
            const err = e as { data?: { message?: string }; message?: string };
            toast.add({
                title: err?.data?.message || err?.message || "更新排序失敗",
                color: "error"
            });
            return false;
        } finally {
            updateLoading.value = false;
        }
    };

    return {
        loading,
        updateLoading,
        fetchCategories,
        fetchList,
        addCategory,
        updateCategory,
        deleteCategory,
        updateCategorySortOrder,
        addBicycle,
        updateBicycle,
        deleteBicycle,
        updateBicycleSortOrder
    };
};
