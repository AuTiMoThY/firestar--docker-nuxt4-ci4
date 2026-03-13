import type { Ref } from "vue";

export const useAppProductsCategory = () => {
    const modalOpen = ref(false);
    const { public: runtimePublic } = useRuntimeConfig();
    const apiBase = runtimePublic.apiBase;
    const toast = useToast();
    const data = useState<any[]>("products-category-data", () => []);
    const loading = useState("products-category-loading", () => false);
    const submitError = ref("");

    const form = reactive<{ label: string; parent_id: number | null }>({
        label: "",
        parent_id: null
    });

    const errors = reactive<{ label: string | false }>({
        label: false
    });

    const fetchData = async () => {
        loading.value = true;
        const res = await $fetch<{
            success: boolean;
            data: any[];
            message?: string;
        }>(`${apiBase}/products-category/get?tree=1`, { method: "GET" });
        if (res?.success) {
            data.value = (res.data || []).filter(Boolean);
        } else {
            console.error(res.message);
            toast.add({ title: res.message, color: "error" });
        }
        loading.value = false;
    };

    const updateSortOrder = async (
        list: any[],
        options?: { silent?: boolean }
    ): Promise<boolean> => {
        const payload = (list || []).map((item, index) => ({
            id: item?.id,
            sort_order: index + 1
        }));
        try {
            const res = await $fetch<{ success: boolean; message?: string }>(
                `${apiBase}/products-category/update-sort-order`,
                { method: "POST", body: payload }
            );
            if (res?.success) {
                if (!options?.silent) toast.add({ title: "排序已更新", color: "success" });
                return true;
            }
            toast.add({ title: res.message, color: "error" });
            return false;
        } catch (error: any) {
            toast.add({ title: error?.message || "更新排序失敗", color: "error" });
            return false;
        }
    };

    const batchSaveSortOrder = async (rootList: any[]) => {
        const lists: any[][] = [];
        const collect = (nodes: any[]) => {
            if (!nodes?.length) return;
            lists.push(nodes);
            nodes.forEach((n) => {
                if (n?.children?.length) collect(n.children);
            });
        };
        collect(rootList || []);
        for (const list of lists) {
            const ok = await updateSortOrder(list, { silent: true });
            if (!ok) return;
        }
        await fetchData();
        toast.add({ title: "排序已更新", color: "success" });
    };

    const resetForm = (parentId: number | null = null) => {
        form.label = "";
        form.parent_id = parentId;
        errors.label = false;
        submitError.value = "";
    };

    const clearError = (field: keyof typeof errors) => {
        errors[field] = false;
    };

    const validateForm = (): boolean => {
        submitError.value = "";
        errors.label = false;
        if (!form.label || form.label.trim() === "") {
            errors.label = "請輸入類別名稱";
            return false;
        }
        if (form.label.trim().length > 150) {
            errors.label = "類別名稱長度不能超過150個字元";
            return false;
        }
        return true;
    };

    const loadFormData = (level: any) => {
        if (!level) return;
        form.label = level.label || "";
        form.parent_id = level.parent_id ?? null;
    };

    const addLevel = async (
        event?: Event,
        options?: {
            parentId?: number | null;
            closeModalRef?: Ref<boolean>;
            onSuccess?: () => void;
        }
    ) => {
        if (event) event.preventDefault();
        if (!validateForm()) return false;
        loading.value = true;
        const targetModal = options?.closeModalRef ?? modalOpen;
        const parentId = options?.parentId ?? form.parent_id ?? null;
        try {
            const response = await $fetch<{
                success: boolean;
                message: string;
                data?: { id: number };
            }>(`${apiBase}/products-category/add`, {
                method: "POST",
                body: { label: form.label.trim(), parent_id: parentId },
                headers: { "Content-Type": "application/json" },
                credentials: "include"
            });
            if (response.success) {
                toast.add({ title: response.message, color: "success" });
                resetForm(parentId);
                targetModal.value = false;
                options?.onSuccess?.();
                return true;
            }
            toast.add({ title: response.message, color: "error" });
            return false;
        } catch (error: any) {
            const errData = error?.data || error?.response?._data;
            const fieldErrors = errData?.errors && typeof errData.errors === "object" ? errData.errors : null;
            if (fieldErrors?.label) errors.label = Array.isArray(fieldErrors.label) ? fieldErrors.label.join(", ") : fieldErrors.label;
            const msg = typeof errData?.message === "string" ? errData.message : error?.message || "新增類別失敗";
            submitError.value = msg;
            toast.add({ title: msg, color: "error" });
            return false;
        } finally {
            loading.value = false;
        }
    };

    const deleteLevel = async (level: any, options?: { onSuccess?: () => void }) => {
        if (!level?.id) return false;
        try {
            const response = await $fetch<{ success: boolean; message: string }>(
                `${apiBase}/products-category/delete`,
                {
                    method: "POST",
                    body: { id: level.id },
                    headers: { "Content-Type": "application/json" },
                    credentials: "include"
                }
            );
            if (response.success) {
                toast.add({ title: response.message ?? "刪除成功", color: "success" });
                options?.onSuccess?.();
                return true;
            }
            toast.add({ title: response.message || "刪除失敗", color: "error" });
            return false;
        } catch (error: any) {
            const errData = error?.data || error?.response?._data;
            const msg = typeof errData?.message === "string" ? errData.message : error?.message || "刪除失敗";
            toast.add({ title: msg, color: "error" });
            return false;
        }
    };

    const updateLevel = async (
        event?: Event,
        options?: {
            levelId: number | string;
            closeModalRef?: Ref<boolean>;
            onSuccess?: () => void;
        }
    ) => {
        if (event) event.preventDefault();
        if (!options?.levelId) {
            toast.add({ title: "缺少類別 ID", color: "error" });
            return false;
        }
        if (!validateForm()) return false;
        loading.value = true;
        const targetModal = options?.closeModalRef ?? modalOpen;
        try {
            const response = await $fetch<{ success: boolean; message: string }>(
                `${apiBase}/products-category/update`,
                {
                    method: "POST",
                    body: { id: options.levelId, label: form.label.trim() },
                    headers: { "Content-Type": "application/json" },
                    credentials: "include"
                }
            );
            if (response.success) {
                toast.add({ title: response.message, color: "success" });
                resetForm();
                targetModal.value = false;
                options?.onSuccess?.();
                return true;
            }
            toast.add({ title: response.message, color: "error" });
            return false;
        } catch (error: any) {
            const errData = error?.data || error?.response?._data;
            if (errData?.errors?.label) errors.label = Array.isArray(errData.errors.label) ? errData.errors.label.join(", ") : errData.errors.label;
            const msg = typeof errData?.message === "string" ? errData.message : error?.message || "更新失敗";
            submitError.value = msg;
            toast.add({ title: msg, color: "error" });
            return false;
        } finally {
            loading.value = false;
        }
    };

    return {
        data,
        loading,
        fetchData,
        updateSortOrder,
        batchSaveSortOrder,
        deleteLevel,
        form,
        errors,
        submitError,
        clearError,
        resetForm,
        loadFormData,
        addLevel,
        updateLevel,
        modalOpen
    };
};
