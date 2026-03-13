const apiBase = () => (useRuntimeConfig().public as { apiBase: string }).apiBase;

export const useAppFaq = () => {
    const toast = useToast();

    const pageData = useState<any | null>("app-faq-page-data", () => null);
    const pageLoading = useState("app-faq-page-loading", () => false);
    const pageSubmitError = ref("");

    const form = reactive<{ content: string }>({
        content: "",
    });

    const fetchPageData = async () => {
        pageLoading.value = true;
        try {
            const res = await $fetch<{
                success: boolean;
                data: any | null;
                message?: string;
            }>(`${apiBase()}/app-faq/get`, {
                method: "GET",
                credentials: "include",
            });
            if (res?.success) {
                pageData.value = res.data;
                form.content = res.data?.content ?? "";
            } else {
                toast.add({ title: res.message || "取得資料失敗", color: "error" });
            }
        } catch (error: any) {
            console.error("fetchPageData error", error);
            toast.add({ title: (error as Error).message || "取得資料失敗", color: "error" });
        } finally {
            pageLoading.value = false;
        }
    };

    const savePage = async () => {
        pageLoading.value = true;
        pageSubmitError.value = "";
        try {
            const response = await $fetch<{ success: boolean; message: string }>(
                `${apiBase()}/app-faq/save`,
                {
                    method: "POST",
                    body: { content: form.content },
                    headers: { "Content-Type": "application/json" },
                    credentials: "include",
                }
            );
            if (response.success) {
                toast.add({ title: response.message, color: "success" });
                await fetchPageData();
                return true;
            }
            toast.add({ title: response.message, color: "error" });
            return false;
        } catch (error: any) {
            const msg = error?.data?.message || error?.message || "儲存失敗";
            pageSubmitError.value = msg;
            toast.add({ title: msg, color: "error" });
            return false;
        } finally {
            pageLoading.value = false;
        }
    };

    return {
        pageData,
        pageLoading,
        pageSubmitError,
        form,
        fetchPageData,
        savePage,
    };
};

export const useAppFaqCategory = () => {
    const toast = useToast();
    const categories = useState<any[]>("app-faq-categories", () => []);
    const loading = ref(false);

    const fetchCategories = async () => {
        loading.value = true;
        try {
            const res = await $fetch<{ success: boolean; data: any[]; message?: string }>(
                `${apiBase()}/app-faq-category/get`,
                { method: "GET", credentials: "include" }
            );
            if (res?.success) {
                categories.value = res.data ?? [];
            } else {
                toast.add({ title: res.message || "取得分類失敗", color: "error" });
            }
        } catch (e: any) {
            toast.add({ title: e?.message || "取得分類失敗", color: "error" });
        } finally {
            loading.value = false;
        }
    };

    const add = async (name: string, sortOrder: number = 0) => {
        const res = await $fetch<{ success: boolean; message: string; id?: number }>(
            `${apiBase()}/app-faq-category/add`,
            {
                method: "POST",
                body: { name, sort_order: sortOrder },
                headers: { "Content-Type": "application/json" },
                credentials: "include",
            }
        );
        if (res.success) {
            toast.add({ title: res.message, color: "success" });
            await fetchCategories();
            return res.id ?? null;
        }
        toast.add({ title: res.message, color: "error" });
        return null;
    };

    const update = async (id: number, data: { name?: string; sort_order?: number }) => {
        const res = await $fetch<{ success: boolean; message: string }>(
            `${apiBase()}/app-faq-category/update`,
            {
                method: "POST",
                body: { id, ...data },
                headers: { "Content-Type": "application/json" },
                credentials: "include",
            }
        );
        if (res.success) {
            toast.add({ title: res.message, color: "success" });
            await fetchCategories();
            return true;
        }
        toast.add({ title: res.message, color: "error" });
        return false;
    };

    const remove = async (id: number) => {
        const res = await $fetch<{ success: boolean; message: string }>(
            `${apiBase()}/app-faq-category/delete`,
            {
                method: "POST",
                body: { id },
                headers: { "Content-Type": "application/json" },
                credentials: "include",
            }
        );
        if (res.success) {
            toast.add({ title: res.message, color: "success" });
            await fetchCategories();
            return true;
        }
        toast.add({ title: res.message, color: "error" });
        return false;
    };

    const updateSortOrder = async (list: { id: number; sort_order: number }[]) => {
        const res = await $fetch<{ success: boolean; message: string }>(
            `${apiBase()}/app-faq-category/update-sort-order`,
            {
                method: "POST",
                body: { list },
                headers: { "Content-Type": "application/json" },
                credentials: "include",
            }
        );
        if (res.success) {
            toast.add({ title: res.message, color: "success" });
            await fetchCategories();
            return true;
        }
        toast.add({ title: res.message, color: "error" });
        return false;
    };

    return {
        categories,
        loading,
        fetchCategories,
        add,
        update,
        remove,
        updateSortOrder,
    };
};

export const useAppFaqItem = () => {
    const toast = useToast();
    const items = useState<any[]>("app-faq-items", () => []);
    const loading = ref(false);

    const fetchItems = async (categoryId?: number) => {
        loading.value = true;
        try {
            const url = categoryId
                ? `${apiBase()}/app-faq-item/get?category_id=${categoryId}`
                : `${apiBase()}/app-faq-item/get`;
            const res = await $fetch<{ success: boolean; data: any[]; message?: string }>(url, {
                method: "GET",
                credentials: "include",
            });
            if (res?.success) {
                items.value = res.data ?? [];
            } else {
                toast.add({ title: res.message || "取得問題失敗", color: "error" });
            }
        } catch (e: any) {
            toast.add({ title: e?.message || "取得問題失敗", color: "error" });
        } finally {
            loading.value = false;
        }
    };

    const add = async (payload: {
        category_id: number;
        title: string;
        content: string;
        sort_order?: number;
    }) => {
        const res = await $fetch<{ success: boolean; message: string; id?: number }>(
            `${apiBase()}/app-faq-item/add`,
            {
                method: "POST",
                body: { ...payload, sort_order: payload.sort_order ?? 0 },
                headers: { "Content-Type": "application/json" },
                credentials: "include",
            }
        );
        if (res.success) {
            toast.add({ title: res.message, color: "success" });
            await fetchItems(payload.category_id);
            return res.id ?? null;
        }
        toast.add({ title: res.message, color: "error" });
        return null;
    };

    const update = async (
        id: number,
        data: { category_id?: number; title?: string; content?: string; sort_order?: number }
    ) => {
        const res = await $fetch<{ success: boolean; message: string }>(
            `${apiBase()}/app-faq-item/update`,
            {
                method: "POST",
                body: { id, ...data },
                headers: { "Content-Type": "application/json" },
                credentials: "include",
            }
        );
        if (res.success) {
            toast.add({ title: res.message, color: "success" });
            if (data.category_id != null) await fetchItems(data.category_id);
            else await fetchItems();
            return true;
        }
        toast.add({ title: res.message, color: "error" });
        return false;
    };

    const remove = async (id: number, categoryId?: number) => {
        const res = await $fetch<{ success: boolean; message: string }>(
            `${apiBase()}/app-faq-item/delete`,
            {
                method: "POST",
                body: { id },
                headers: { "Content-Type": "application/json" },
                credentials: "include",
            }
        );
        if (res.success) {
            toast.add({ title: res.message, color: "success" });
            if (categoryId != null) await fetchItems(categoryId);
            else await fetchItems();
            return true;
        }
        toast.add({ title: res.message, color: "error" });
        return false;
    };

    const updateSortOrder = async (list: { id: number; sort_order: number }[]) => {
        const res = await $fetch<{ success: boolean; message: string }>(
            `${apiBase()}/app-faq-item/update-sort-order`,
            {
                method: "POST",
                body: { list },
                headers: { "Content-Type": "application/json" },
                credentials: "include",
            }
        );
        if (res.success) {
            toast.add({ title: res.message, color: "success" });
            await fetchItems();
            return true;
        }
        toast.add({ title: res.message, color: "error" });
        return false;
    };

    return {
        items,
        loading,
        fetchItems,
        add,
        update,
        remove,
        updateSortOrder,
    };
};
