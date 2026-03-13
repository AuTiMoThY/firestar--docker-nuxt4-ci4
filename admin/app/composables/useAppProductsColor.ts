import type { Ref } from "vue";

export interface ProductsColorItem {
    c_id: number;
    c_no: string;
    c_stylenum: string;
    c_name: string;
    c_pic: string;
    pic_url?: string;
    created_at?: string;
    updated_at?: string;
}

export interface ProductsColorFetchParams {
    searchStyleNum?: string;
    searchCNo?: string;
    sortby?: string;
}

export const useAppProductsColor = () => {
    const { public: runtimePublic } = useRuntimeConfig();
    const apiBase = runtimePublic.apiBase;
    const toast = useToast();
    const data = useState<ProductsColorItem[]>("products-color-data", () => []);
    const loading = useState("products-color-loading", () => false);
    const submitError = ref("");

    const form = reactive<{ c_no: string; c_stylenum: string; c_name: string; c_pic: string }>({
        c_no: "",
        c_stylenum: "",
        c_name: "",
        c_pic: ""
    });

    const errors = reactive<{
        c_no: string | false;
        c_stylenum: string | false;
        c_name: string | false;
        c_pic: string | false;
    }>({
        c_no: false,
        c_stylenum: false,
        c_name: false,
        c_pic: false
    });

    const fetchData = async (params?: ProductsColorFetchParams) => {
        loading.value = true;
        try {
            const q = new URLSearchParams();
            if (params?.searchStyleNum) q.set("searchStyleNum", params.searchStyleNum);
            if (params?.searchCNo) q.set("searchCNo", params.searchCNo);
            if (params?.sortby) q.set("sortby", params.sortby);
            const query = q.toString();
            const url = `${apiBase}/products-color/get${query ? `?${query}` : ""}`;
            const res = await $fetch<{
                success: boolean;
                data?: ProductsColorItem[];
                message?: string;
            }>(url, { method: "GET", credentials: "include" });
            if (res?.success && Array.isArray(res.data)) {
                data.value = res.data;
            } else {
                toast.add({ title: res?.message || "取得列表失敗", color: "error" });
            }
        } catch (error: any) {
            const msg = error?.data?.message || error?.message || "取得列表失敗";
            toast.add({ title: msg, color: "error" });
        } finally {
            loading.value = false;
        }
    };

    /** 上傳顏色圖片至 uploads/color/，回傳檔名（供 c_pic 使用） */
    const uploadColorImage = async (file: File): Promise<string | null> => {
        try {
            const formData = new FormData();
            formData.append("image", file);
            const res = await $fetch<{ success: boolean; filename?: string; url?: string; message?: string }>(
                `${apiBase}/upload/color`,
                {
                    method: "POST",
                    body: formData,
                    credentials: "include"
                }
            );
            if (res?.success && res?.filename) {
                return res.filename;
            }
            toast.add({ title: res?.message || "上傳失敗", color: "error" });
            return null;
        } catch (error: any) {
            const msg = error?.data?.message || error?.message || "上傳失敗";
            toast.add({ title: msg, color: "error" });
            return null;
        }
    };

    const resetForm = () => {
        form.c_no = "";
        form.c_stylenum = "";
        form.c_name = "";
        form.c_pic = "";
        errors.c_no = false;
        errors.c_stylenum = false;
        errors.c_name = false;
        errors.c_pic = false;
        submitError.value = "";
    };

    const clearError = (field: keyof typeof errors) => {
        errors[field] = false;
    };

    const validateForm = (requirePic = false): boolean => {
        submitError.value = "";
        errors.c_no = false;
        errors.c_stylenum = false;
        errors.c_name = false;
        errors.c_pic = false;
        if (!form.c_no || form.c_no.trim() === "") {
            errors.c_no = "請選擇或輸入顏色編號";
            return false;
        }
        if (form.c_no.trim().length > 10) {
            errors.c_no = "顏色編號最多 10 個字元";
            return false;
        }
        if (!form.c_stylenum || form.c_stylenum.trim() === "") {
            errors.c_stylenum = "請輸入款號";
            return false;
        }
        if (form.c_stylenum.trim().length > 20) {
            errors.c_stylenum = "款號最多 20 個字元";
            return false;
        }
        if (!form.c_name || form.c_name.trim() === "") {
            errors.c_name = "請輸入顏色名稱";
            return false;
        }
        if (form.c_name.trim().length > 100) {
            errors.c_name = "顏色名稱最多 100 個字元";
            return false;
        }
        if (requirePic && !form.c_pic) {
            errors.c_pic = "請上傳圖片";
            return false;
        }
        return true;
    };

    const loadFormData = (item: ProductsColorItem | null) => {
        if (!item) return;
        form.c_no = item.c_no || "";
        form.c_stylenum = item.c_stylenum || "";
        form.c_name = item.c_name || "";
        form.c_pic = item.c_pic || "";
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
                data?: { c_id: number };
            }>(`${apiBase}/products-color/add`, {
                method: "POST",
                body: {
                    c_no: form.c_no.trim(),
                    c_stylenum: form.c_stylenum.trim(),
                    c_name: form.c_name.trim(),
                    c_pic: form.c_pic.trim()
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
        } catch (error: any) {
            const errData = error?.data || error?.response?._data;
            const fieldErrors = errData?.errors && typeof errData.errors === "object" ? errData.errors : null;
            if (fieldErrors?.c_no) errors.c_no = Array.isArray(fieldErrors.c_no) ? fieldErrors.c_no.join(", ") : fieldErrors.c_no;
            if (fieldErrors?.c_stylenum) errors.c_stylenum = Array.isArray(fieldErrors.c_stylenum) ? fieldErrors.c_stylenum.join(", ") : fieldErrors.c_stylenum;
            if (fieldErrors?.c_name) errors.c_name = Array.isArray(fieldErrors.c_name) ? fieldErrors.c_name.join(", ") : fieldErrors.c_name;
            if (fieldErrors?.c_pic) errors.c_pic = Array.isArray(fieldErrors.c_pic) ? fieldErrors.c_pic.join(", ") : fieldErrors.c_pic;
            const msg = typeof errData?.message === "string" ? errData.message : error?.message || "新增失敗";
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
            cId: number;
            closeModalRef?: Ref<boolean>;
            onSuccess?: () => void;
        }
    ) => {
        if (event) event.preventDefault();
        if (options?.cId == null) {
            toast.add({ title: "缺少 c_id", color: "error" });
            return false;
        }
        if (!validateForm(false)) return false;
        loading.value = true;
        const targetModal = options?.closeModalRef;
        try {
            const body: Record<string, string | number> = {
                c_id: options.cId,
                c_no: form.c_no.trim(),
                c_stylenum: form.c_stylenum.trim(),
                c_name: form.c_name.trim()
            };
            if (form.c_pic) body.c_pic = form.c_pic.trim();
            const response = await $fetch<{ success: boolean; message: string }>(
                `${apiBase}/products-color/update`,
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
        } catch (error: any) {
            const errData = error?.data || error?.response?._data;
            if (errData?.errors?.c_no) errors.c_no = Array.isArray(errData.errors.c_no) ? errData.errors.c_no.join(", ") : errData.errors.c_no;
            if (errData?.errors?.c_stylenum) errors.c_stylenum = Array.isArray(errData.errors.c_stylenum) ? errData.errors.c_stylenum.join(", ") : errData.errors.c_stylenum;
            if (errData?.errors?.c_name) errors.c_name = Array.isArray(errData.errors.c_name) ? errData.errors.c_name.join(", ") : errData.errors.c_name;
            if (errData?.errors?.c_pic) errors.c_pic = Array.isArray(errData.errors.c_pic) ? errData.errors.c_pic.join(", ") : errData.errors.c_pic;
            const msg = typeof errData?.message === "string" ? errData.message : error?.message || "更新失敗";
            submitError.value = msg;
            toast.add({ title: msg, color: "error" });
            return false;
        } finally {
            loading.value = false;
        }
    };

    const deleteItem = async (
        item: ProductsColorItem | { c_id: number },
        options?: { onSuccess?: () => void }
    ) => {
        const cId = item?.c_id;
        if (cId == null) return false;
        try {
            const response = await $fetch<{ success: boolean; message: string }>(
                `${apiBase}/products-color/delete`,
                {
                    method: "POST",
                    body: { c_id: cId },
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
        uploadColorImage,
        addItem,
        updateItem,
        deleteItem
    };
};
