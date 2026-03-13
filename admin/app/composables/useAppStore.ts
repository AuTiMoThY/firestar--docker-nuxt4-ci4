import type { Ref } from "vue";

export type StoreArea = "north" | "middle" | "south" | "east" | "islands";

export interface StoreItem {
    id: number;
    area: StoreArea;
    store: string;
    addr: string;
    phone: string;
    sort_order?: number;
    created_at?: string;
    updated_at?: string;
}

export const STORE_AREA_OPTIONS: { value: StoreArea; label: string }[] = [
    { value: "north", label: "北部地區" },
    { value: "middle", label: "中部地區" },
    { value: "south", label: "南部地區" },
    { value: "east", label: "東部地區" },
    { value: "islands", label: "離島地區" }
];

export const useAppStore = () => {
    const { public: runtimePublic } = useRuntimeConfig();
    const apiBase = runtimePublic.apiBase;
    const toast = useToast();
    const data = useState<StoreItem[]>("app-store-data", () => []);
    const loading = useState("app-store-loading", () => false);
    const updateLoading = useState("app-store-update-loading", () => false);
    const submitError = ref("");

    const form = reactive<{ area: StoreArea; store: string; addr: string; phone: string }>({
        area: "north",
        store: "",
        addr: "",
        phone: ""
    });

    const errors = reactive<{
        area: string | false;
        store: string | false;
        addr: string | false;
        phone: string | false;
    }>({
        area: false,
        store: false,
        addr: false,
        phone: false
    });

    const fetchData = async (area?: StoreArea | null) => {
        loading.value = true;
        try {
            const url =
                area != null
                    ? `${apiBase}/app-store/get?area=${encodeURIComponent(area)}`
                    : `${apiBase}/app-store/get`;
            const res = await $fetch<{
                success: boolean;
                data?: StoreItem[];
                message?: string;
            }>(url, { method: "GET", credentials: "include" });
            if (res?.success && Array.isArray(res.data)) {
                data.value = [...res.data];
            } else {
                toast.add({ title: res?.message || "取得經銷據點失敗", color: "error" });
            }
        } catch (error: unknown) {
            const err = error as { data?: { message?: string }; message?: string };
            const msg = err?.data?.message || err?.message || "取得經銷據點失敗";
            toast.add({ title: msg, color: "error" });
        } finally {
            loading.value = false;
        }
    };

    const resetForm = () => {
        form.area = "north";
        form.store = "";
        form.addr = "";
        form.phone = "";
        errors.area = false;
        errors.store = false;
        errors.addr = false;
        errors.phone = false;
        submitError.value = "";
    };

    const clearError = (field: keyof typeof errors) => {
        errors[field] = false;
    };

    const validateForm = (): boolean => {
        submitError.value = "";
        errors.area = false;
        errors.store = false;
        errors.addr = false;
        errors.phone = false;
        if (!form.store || form.store.trim() === "") {
            errors.store = "請輸入門市名稱";
            return false;
        }
        if (form.store.trim().length > 200) {
            errors.store = "門市名稱最多 200 個字元";
            return false;
        }
        if (form.addr.length > 500) {
            errors.addr = "地址最多 500 個字元";
            return false;
        }
        if (form.phone.length > 50) {
            errors.phone = "電話最多 50 個字元";
            return false;
        }
        return true;
    };

    const loadFormData = (item: StoreItem | null) => {
        if (!item) return;
        form.area = item.area;
        form.store = item.store || "";
        form.addr = item.addr || "";
        form.phone = item.phone || "";
    };

    const addItem = async (
        event?: Event,
        options?: {
            closeModalRef?: Ref<boolean>;
            onSuccess?: () => void;
        }
    ) => {
        console.log(form);
        
        if (event) event.preventDefault();
        if (!validateForm()) return false;
        loading.value = true;
        const targetModal = options?.closeModalRef;
        try {
            const response = await $fetch<{
                success: boolean;
                message: string;
                data?: { id: number };
            }>(`${apiBase}/app-store/add`, {
                method: "POST",
                body: {
                    area: form.area,
                    store: form.store.trim(),
                    addr: form.addr.trim(),
                    phone: form.phone.trim()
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
            const err = error as { data?: { message?: string; errors?: Record<string, string | string[]> }; message?: string };
            const fieldErrors = err?.data?.errors && typeof err.data.errors === "object" ? err.data.errors : null;
            if (fieldErrors?.store) errors.store = Array.isArray(fieldErrors.store) ? fieldErrors.store.join(", ") : fieldErrors.store;
            if (fieldErrors?.addr) errors.addr = Array.isArray(fieldErrors.addr) ? fieldErrors.addr.join(", ") : fieldErrors.addr;
            if (fieldErrors?.phone) errors.phone = Array.isArray(fieldErrors.phone) ? fieldErrors.phone.join(", ") : fieldErrors.phone;
            const msg = typeof err?.data?.message === "string" ? err.data.message : err?.message || "新增經銷據點失敗";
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
            toast.add({ title: "缺少據點 ID", color: "error" });
            return false;
        }
        if (!validateForm()) return false;
        loading.value = true;
        const targetModal = options?.closeModalRef;
        try {
            const response = await $fetch<{ success: boolean; message: string }>(
                `${apiBase}/app-store/update`,
                {
                    method: "POST",
                    body: {
                        id: options.id,
                        area: form.area,
                        store: form.store.trim(),
                        addr: form.addr.trim(),
                        phone: form.phone.trim()
                    },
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
            const err = error as { data?: { message?: string; errors?: Record<string, string | string[]> }; message?: string };
            if (err?.data?.errors?.store) errors.store = Array.isArray(err.data.errors.store) ? err.data.errors.store.join(", ") : err.data.errors.store;
            if (err?.data?.errors?.addr) errors.addr = Array.isArray(err.data.errors.addr) ? err.data.errors.addr.join(", ") : err.data.errors.addr;
            if (err?.data?.errors?.phone) errors.phone = Array.isArray(err.data.errors.phone) ? err.data.errors.phone.join(", ") : err.data.errors.phone;
            const msg = typeof err?.data?.message === "string" ? err.data.message : err?.message || "更新失敗";
            submitError.value = msg;
            toast.add({ title: msg, color: "error" });
            return false;
        } finally {
            loading.value = false;
        }
    };

    const deleteItem = async (
        item: StoreItem | { id: number },
        options?: { onSuccess?: () => void }
    ) => {
        const id = item?.id;
        if (id == null) return false;
        try {
            const response = await $fetch<{ success: boolean; message: string }>(
                `${apiBase}/app-store/delete`,
                {
                    method: "POST",
                    body: { id },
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
        } catch (error: unknown) {
            const err = error as { data?: { message?: string }; message?: string };
            const msg = typeof err?.data?.message === "string" ? err.data.message : err?.message || "刪除失敗";
            toast.add({ title: msg, color: "error" });
            return false;
        }
    };

    /** 批次更新經銷據點排序（list 為依新順序的 { id, sort_order } 陣列） */
    const updateSortOrder = async (
        list: { id: number; sort_order: number }[]
    ): Promise<boolean> => {
        if (!list?.length) {
            toast.add({ title: "無排序資料可更新", color: "warning" });
            return false;
        }
        updateLoading.value = true;
        try {
            const res = await $fetch<{ success: boolean; message?: string }>(
                `${apiBase}/app-store/update-sort-order`,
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
        data,
        loading,
        updateLoading,
        fetchData,
        form,
        errors,
        submitError,
        clearError,
        resetForm,
        loadFormData,
        addItem,
        updateItem,
        deleteItem,
        updateSortOrder
    };
};
