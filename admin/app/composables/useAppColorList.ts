import type { Ref } from "vue";

export interface ColorListItem {
    cl_id: number;
    cl_no: string;
    cl_name: string;
    sort_order?: number;
    created_at?: string;
    updated_at?: string;
}

export const useAppColorList = () => {
    const { public: runtimePublic } = useRuntimeConfig();
    const apiBase = runtimePublic.apiBase;
    const toast = useToast();
    const data = useState<ColorListItem[]>("color-list-data", () => []);
    const loading = useState("color-list-loading", () => false);
    const submitError = ref("");

    const form = reactive<{ cl_no: string; cl_name: string }>({
        cl_no: "",
        cl_name: ""
    });

    const errors = reactive<{ cl_no: string | false; cl_name: string | false }>({
        cl_no: false,
        cl_name: false
    });

    const fetchData = async () => {
        loading.value = true;
        try {
            const res = await $fetch<{
                success: boolean;
                data?: ColorListItem[];
                message?: string;
            }>(`${apiBase}/color-list/get`, { method: "GET", credentials: "include" });
            if (res?.success && Array.isArray(res.data)) {
                data.value = [...res.data].sort((a, b) => (a.cl_no || "").localeCompare(b.cl_no || "", undefined, { numeric: true }));
            } else {
                toast.add({ title: res?.message || "取得顏色清單失敗", color: "error" });
            }
        } catch (error: any) {
            const msg = error?.data?.message || error?.message || "取得顏色清單失敗";
            toast.add({ title: msg, color: "error" });
        } finally {
            loading.value = false;
        }
    };

    const resetForm = () => {
        form.cl_no = "";
        form.cl_name = "";
        errors.cl_no = false;
        errors.cl_name = false;
        submitError.value = "";
    };

    const clearError = (field: keyof typeof errors) => {
        errors[field] = false;
    };

    const validateForm = (): boolean => {
        submitError.value = "";
        errors.cl_no = false;
        errors.cl_name = false;
        if (!form.cl_no || form.cl_no.trim() === "") {
            errors.cl_no = "請輸入顏色編號";
            return false;
        }
        if (form.cl_no.trim().length > 10) {
            errors.cl_no = "顏色編號最多 10 個字元";
            return false;
        }
        if (!form.cl_name || form.cl_name.trim() === "") {
            errors.cl_name = "請輸入顏色名稱";
            return false;
        }
        if (form.cl_name.trim().length > 100) {
            errors.cl_name = "顏色名稱最多 100 個字元";
            return false;
        }
        return true;
    };

    const loadFormData = (item: ColorListItem | null) => {
        if (!item) return;
        form.cl_no = item.cl_no || "";
        form.cl_name = item.cl_name || "";
    };

    const addItem = async (
        event?: Event,
        options?: {
            closeModalRef?: Ref<boolean>;
            onSuccess?: () => void;
        }
    ) => {
        if (event) event.preventDefault();
        if (!validateForm()) return false;
        loading.value = true;
        const targetModal = options?.closeModalRef;
        try {
            const response = await $fetch<{
                success: boolean;
                message: string;
                data?: { cl_id: number };
            }>(`${apiBase}/color-list/add`, {
                method: "POST",
                body: { cl_no: form.cl_no.trim(), cl_name: form.cl_name.trim() },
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
            if (fieldErrors?.cl_no) errors.cl_no = Array.isArray(fieldErrors.cl_no) ? fieldErrors.cl_no.join(", ") : fieldErrors.cl_no;
            if (fieldErrors?.cl_name) errors.cl_name = Array.isArray(fieldErrors.cl_name) ? fieldErrors.cl_name.join(", ") : fieldErrors.cl_name;
            const msg = typeof errData?.message === "string" ? errData.message : error?.message || "新增顏色失敗";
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
            clId: number;
            closeModalRef?: Ref<boolean>;
            onSuccess?: () => void;
        }
    ) => {
        if (event) event.preventDefault();
        if (options?.clId == null) {
            toast.add({ title: "缺少顏色 ID", color: "error" });
            return false;
        }
        if (!validateForm()) return false;
        loading.value = true;
        const targetModal = options?.closeModalRef;
        try {
            const response = await $fetch<{ success: boolean; message: string }>(
                `${apiBase}/color-list/update`,
                {
                    method: "POST",
                    body: { cl_id: options.clId, cl_no: form.cl_no.trim(), cl_name: form.cl_name.trim() },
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
            if (errData?.errors?.cl_no) errors.cl_no = Array.isArray(errData.errors.cl_no) ? errData.errors.cl_no.join(", ") : errData.errors.cl_no;
            if (errData?.errors?.cl_name) errors.cl_name = Array.isArray(errData.errors.cl_name) ? errData.errors.cl_name.join(", ") : errData.errors.cl_name;
            const msg = typeof errData?.message === "string" ? errData.message : error?.message || "更新失敗";
            submitError.value = msg;
            toast.add({ title: msg, color: "error" });
            return false;
        } finally {
            loading.value = false;
        }
    };

    const deleteItem = async (item: ColorListItem | { cl_id: number }, options?: { onSuccess?: () => void }) => {
        const clId = item?.cl_id;
        if (clId == null) return false;
        try {
            const response = await $fetch<{ success: boolean; message: string }>(
                `${apiBase}/color-list/delete`,
                {
                    method: "POST",
                    body: { cl_id: clId },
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
        addItem,
        updateItem,
        deleteItem
    };
};
