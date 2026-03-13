import type { Ref } from "vue";

export interface ProductsLabelItem {
    id: number;
    name: string;
    pic: string;
    pic_url?: string;
    created_at?: string;
    updated_at?: string;
}

export const useAppProductsLabel = () => {
    const { public: runtimePublic } = useRuntimeConfig();
    const apiBase = runtimePublic.apiBase;
    const toast = useToast();
    const data = useState<ProductsLabelItem[]>("products-label-data", () => []);
    const loading = useState("products-label-loading", () => false);
    const submitError = ref("");

    const form = reactive<{ name: string; pic: string }>({
        name: "",
        pic: ""
    });

    const errors = reactive<{
        name: string | false;
        pic: string | false;
    }>({
        name: false,
        pic: false
    });

    const fetchData = async () => {
        loading.value = true;
        try {
            const res = await $fetch<{
                success: boolean;
                data?: ProductsLabelItem[];
                message?: string;
            }>(`${apiBase}/products-label/get`, {
                method: "GET",
                credentials: "include"
            });
            if (res?.success && Array.isArray(res.data)) {
                data.value = res.data;
            } else {
                toast.add({
                    title: res?.message || "取得列表失敗",
                    color: "error"
                });
            }
        } catch (error: unknown) {
            const err = error as { data?: { message?: string }; message?: string };
            const msg =
                err?.data?.message || err?.message || "取得列表失敗";
            toast.add({ title: msg, color: "error" });
        } finally {
            loading.value = false;
        }
    };

    /** 上傳標示圖片至 uploads/label/，回傳檔名（供 pic 使用） */
    const uploadLabelImage = async (file: File): Promise<string | null> => {
        try {
            const formData = new FormData();
            formData.append("image", file);
            const res = await $fetch<{
                success: boolean;
                filename?: string;
                url?: string;
                message?: string;
            }>(`${apiBase}/upload/label`, {
                method: "POST",
                body: formData,
                credentials: "include"
            });
            if (res?.success && res?.filename) {
                return res.filename;
            }
            toast.add({
                title: res?.message || "上傳失敗",
                color: "error"
            });
            return null;
        } catch (error: unknown) {
            const err = error as { data?: { message?: string }; message?: string };
            const msg = err?.data?.message || err?.message || "上傳失敗";
            toast.add({ title: msg, color: "error" });
            return null;
        }
    };

    const resetForm = () => {
        form.name = "";
        form.pic = "";
        errors.name = false;
        errors.pic = false;
        submitError.value = "";
    };

    const clearError = (field: keyof typeof errors) => {
        errors[field] = false;
    };

    const validateForm = (requirePic = false): boolean => {
        submitError.value = "";
        errors.name = false;
        errors.pic = false;
        if (!form.name || form.name.trim() === "") {
            errors.name = "請輸入標示名稱";
            return false;
        }
        if (form.name.trim().length > 150) {
            errors.name = "標示名稱最多 150 個字元";
            return false;
        }
        if (requirePic && !form.pic) {
            errors.pic = "請上傳圖片";
            return false;
        }
        return true;
    };

    const loadFormData = (item: ProductsLabelItem | null) => {
        if (!item) return;
        form.name = item.name || "";
        form.pic = item.pic || "";
    };

    const addItem = async (
        event?: Event,
        options?: {
            closeModalRef?: Ref<boolean>;
            onSuccess?: () => void;
        }
    ) => {
        if (event) event.preventDefault();
        if (!validateForm(true)) return false;
        loading.value = true;
        const targetModal = options?.closeModalRef;
        try {
            const response = await $fetch<{
                success: boolean;
                message: string;
                data?: { id: number };
            }>(`${apiBase}/products-label/add`, {
                method: "POST",
                body: {
                    name: form.name.trim(),
                    pic: form.pic.trim()
                },
                headers: { "Content-Type": "application/json" },
                credentials: "include"
            });
            if (response.success) {
                toast.add({ title: response.message, color: "success" });
                resetForm();
                if (targetModal) targetModal.value = false;
                options?.onSuccess?.();
                return true;
            }
            toast.add({ title: response.message, color: "error" });
            return false;
        } catch (error: unknown) {
            const err = error as {
                data?: { errors?: Record<string, string | string[]>; message?: string };
                message?: string;
            };
            const errData = err?.data;
            const fieldErrors =
                errData?.errors && typeof errData.errors === "object"
                    ? errData.errors
                    : null;
            if (fieldErrors?.name)
                errors.name = Array.isArray(fieldErrors.name)
                    ? fieldErrors.name.join(", ")
                    : fieldErrors.name;
            if (fieldErrors?.pic)
                errors.pic = Array.isArray(fieldErrors.pic)
                    ? fieldErrors.pic.join(", ")
                    : fieldErrors.pic;
            const msg =
                typeof errData?.message === "string"
                    ? errData.message
                    : err?.message || "新增失敗";
            submitError.value = msg;
            toast.add({ title: msg, color: "error" });
            return false;
        } finally {
            loading.value = false;
        }
    };

    const updateItem = async (
        event?: Event,
        options?: {
            id: number;
            closeModalRef?: Ref<boolean>;
            onSuccess?: () => void;
        }
    ) => {
        if (event) event.preventDefault();
        if (options?.id == null) {
            toast.add({ title: "缺少 id", color: "error" });
            return false;
        }
        if (!validateForm(false)) return false;
        loading.value = true;
        const targetModal = options?.closeModalRef;
        try {
            const body: Record<string, string | number> = {
                id: options.id,
                name: form.name.trim()
            };
            if (form.pic) body.pic = form.pic.trim();
            const response = await $fetch<{ success: boolean; message: string }>(
                `${apiBase}/products-label/update`,
                {
                    method: "POST",
                    body,
                    headers: { "Content-Type": "application/json" },
                    credentials: "include"
                }
            );
            if (response.success) {
                toast.add({ title: response.message, color: "success" });
                resetForm();
                if (targetModal) targetModal.value = false;
                options?.onSuccess?.();
                return true;
            }
            toast.add({ title: response.message, color: "error" });
            return false;
        } catch (error: unknown) {
            const err = error as {
                data?: { errors?: Record<string, string | string[]>; message?: string };
                message?: string;
            };
            const errData = err?.data;
            if (errData?.errors?.name)
                errors.name = Array.isArray(errData.errors.name)
                    ? errData.errors.name.join(", ")
                    : errData.errors.name;
            if (errData?.errors?.pic)
                errors.pic = Array.isArray(errData.errors.pic)
                    ? errData.errors.pic.join(", ")
                    : errData.errors.pic;
            const msg =
                typeof errData?.message === "string"
                    ? errData.message
                    : err?.message || "更新失敗";
            submitError.value = msg;
            toast.add({ title: msg, color: "error" });
            return false;
        } finally {
            loading.value = false;
        }
    };

    const deleteItem = async (
        item: ProductsLabelItem | { id: number },
        options?: { onSuccess?: () => void }
    ) => {
        const id = item?.id;
        if (id == null) return false;
        try {
            const response = await $fetch<{ success: boolean; message: string }>(
                `${apiBase}/products-label/delete`,
                {
                    method: "POST",
                    body: { id },
                    headers: { "Content-Type": "application/json" },
                    credentials: "include"
                }
            );
            if (response.success) {
                toast.add({
                    title: response.message ?? "刪除成功",
                    color: "success"
                });
                options?.onSuccess?.();
                return true;
            }
            toast.add({
                title: response.message || "刪除失敗",
                color: "error"
            });
            return false;
        } catch (error: unknown) {
            const err = error as {
                data?: { message?: string };
                message?: string;
            };
            const msg =
                typeof err?.data?.message === "string"
                    ? err.data.message
                    : err?.message || "刪除失敗";
            toast.add({ title: msg, color: "error" });
            return false;
        }
    };

    return {
        data,
        loading,
        fetchData,
        form,
        errors,
        submitError,
        clearError,
        resetForm,
        loadFormData,
        validateForm,
        uploadLabelImage,
        addItem,
        updateItem,
        deleteItem
    };
};
