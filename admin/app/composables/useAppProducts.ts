import type { Ref } from "vue";

export interface ProductColorItem {
    color_id: number;
    color_pic: string;
    color_pic_url?: string;
}

/** 列表 API 僅回傳此部分欄位，以減少傳輸量；編輯/詳情請用 getById */
export interface ProductListItem {
    id: number;
    year?: number | string | null;
    style_num: string;
    main_color_pic_url?: string | null;
    category_id: string;
    name_tw: string;
    name_en: string;
}

export interface ProductItem {
    id: number;
    year?: number | string | null;
    style_num: string;
    main_color?: number | null;
    main_color_pic?: string | null;
    main_color_pic_url?: string | null;
    category_id: string;
    name_tw: string;
    name_en: string;
    color: string;
    color_arr?: ProductColorItem[];
    label: string;
    price: string;
    size: string;
    description: string;
    version: string;
    ingredient: string;
    washing: string;
    other: string;
    content: string;
    sort: number;
    created_at?: string;
    updated_at?: string;
}

export interface ProductsFetchParams {
    searchStyleNum?: string;
    /** 第三層分類 ID，用於篩選商品列表 */
    categoryId?: number;
}

export interface ProductForm {
    year: number | string | null;
    style_num: string;
    main_color: number | null;
    category_id: string;
    name_tw: string;
    name_en: string;
    color: ProductColorItem[];
    label: string;
    price: string;
    size: string;
    description: string;
    version: string;
    ingredient: string;
    washing: string;
    other: string;
    content: string;
    sort: number;
}

const defaultForm = (): ProductForm => ({
    year: null,
    style_num: "",
    main_color: null,
    category_id: "",
    name_tw: "",
    name_en: "",
    color: [],
    label: "",
    price: "",
    size: "",
    description: "",
    version: "",
    ingredient: "",
    washing: "",
    other: "",
    content: "",
    sort: 0
});

export const useAppProducts = () => {
    const { public: runtimePublic } = useRuntimeConfig();
    const apiBase = runtimePublic.apiBase;
    const toast = useToast();
    /** 列表資料（API 僅回傳列表必要欄位） */
    const data = useState<ProductListItem[]>("products-data", () => []);
    const loading = useState("products-loading", () => true);
    const submitError = ref("");

    const form = reactive<ProductForm>(defaultForm());

    const errors = reactive<Record<string, string | false>>({
        style_num: false,
        name_tw: false,
        name_en: false
    });

    const fetchData = async (params?: ProductsFetchParams) => {
        loading.value = true;
        try {
            const q = new URLSearchParams();
            if (params?.searchStyleNum) q.set("search_style_num", params.searchStyleNum);
            if (params?.categoryId != null && params.categoryId > 0) q.set("category_id", String(params.categoryId));
            const query = q.toString();
            const url = `${apiBase}/products/get${query ? `?${query}` : ""}`;
            const res = await $fetch<{
                success: boolean;
                data?: ProductListItem[];
                message?: string;
            }>(url, { method: "GET", credentials: "include" });
            if (res?.success && Array.isArray(res.data)) {
                data.value = res.data;
            } else {
                toast.add({ title: res?.message || "取得列表失敗", color: "error" });
            }
        } catch (error: unknown) {
            const err = error as { data?: { message?: string }; message?: string };
            const msg = err?.data?.message || err?.message || "取得列表失敗";
            toast.add({ title: msg, color: "error" });
        } finally {
            loading.value = false;
        }
    };

    const getById = async (id: number): Promise<ProductItem | null> => {
        loading.value = true;

        try {
            const res = await $fetch<{
                success: boolean;
                data?: ProductItem;
                message?: string;
            }>(`${apiBase}/products/get-by-id?id=${id}`, {
                method: "GET",
                credentials: "include"
            });
            if (res?.success && res.data) return res.data;
            toast.add({ title: res?.message || "取得資料失敗", color: "error" });
            return null;
        } catch (error: unknown) {
            const err = error as { data?: { message?: string }; message?: string };
            toast.add({ title: err?.data?.message || err?.message || "取得資料失敗", color: "error" });
            return null;
        } finally {
            loading.value = false;
        }
    };

    const uploadProductImage = async (file: File): Promise<string | null> => {
        try {
            const formData = new FormData();
            formData.append("image", file);
            const res = await $fetch<{
                success: boolean;
                filename?: string;
                url?: string;
                message?: string;
            }>(`${apiBase}/upload/products`, {
                method: "POST",
                body: formData,
                credentials: "include"
            });
            if (res?.success && res?.filename) return res.filename;
            toast.add({ title: res?.message || "上傳失敗", color: "error" });
            return null;
        } catch (error: unknown) {
            const err = error as { data?: { message?: string }; message?: string };
            toast.add({ title: err?.data?.message || err?.message || "上傳失敗", color: "error" });
            return null;
        }
    };

    const resetForm = () => {
        Object.assign(form, defaultForm());
        Object.keys(errors).forEach((k) => (errors[k] = false));
        submitError.value = "";
    };

    const clearError = (field: string) => {
        errors[field] = false;
    };

    const loadFormData = (item: ProductItem) => {
        form.year = item.year ?? null;
        form.style_num = item.style_num ?? "";
        form.main_color = item.main_color ?? null;
        form.category_id = item.category_id ?? "";
        form.name_tw = item.name_tw ?? "";
        form.name_en = item.name_en ?? "";
        form.color = Array.isArray(item.color_arr)
            ? item.color_arr.map((c) => ({
                  color_id: c.color_id,
                  color_pic: c.color_pic ?? "",
                  color_pic_url: c.color_pic_url
              }))
            : (() => {
                  try {
                      const arr = typeof item.color === "string" ? JSON.parse(item.color) : item.color;
                      return Array.isArray(arr) ? arr : [];
                  } catch {
                      return [];
                  }
              })();
        form.label = item.label ?? "";
        form.price = item.price ?? "";
        form.size = item.size ?? "";
        form.description = item.description ?? "";
        form.version = item.version ?? "";
        form.ingredient = item.ingredient ?? "";
        form.washing = item.washing ?? "";
        form.other = item.other ?? "";
        form.content = item.content ?? "";
        form.sort = item.sort ?? 0;
    };

    const addProduct = async (options?: {
        onSuccess?: (id: number) => void;
    }): Promise<boolean> => {
        if (!form.style_num?.trim()) {
            errors.style_num = "請輸入款號";
            return false;
        }
        if (!form.name_tw?.trim()) {
            errors.name_tw = "請輸入中文名稱";
            return false;
        }
        if (!form.name_en?.trim()) {
            errors.name_en = "請輸入英文名稱";
            return false;
        }
        loading.value = true;
        submitError.value = "";
        try {
            const body = {
                year: form.year === "" || form.year === null ? null : Number(form.year),
                style_num: form.style_num.trim(),
                main_color: form.main_color,
                category_id: form.category_id,
                name_tw: form.name_tw.trim(),
                name_en: form.name_en.trim(),
                color: form.color,
                label: form.label,
                price: form.price.trim(),
                size: form.size.trim(),
                description: form.description.trim(),
                version: form.version.trim(),
                ingredient: form.ingredient.trim(),
                washing: form.washing.trim(),
                other: form.other.trim(),
                content: form.content.trim(),
                sort: form.sort
            };
            const res = await $fetch<{
                success: boolean;
                message?: string;
                data?: { id: number };
            }>(`${apiBase}/products/add`, {
                method: "POST",
                body,
                headers: { "Content-Type": "application/json" },
                credentials: "include"
            });
            if (res?.success) {
                toast.add({ title: res.message ?? "新增成功", color: "success" });
                const id = res.data?.id;
                if (id != null) options?.onSuccess?.(id);
                return true;
            }
            toast.add({ title: res?.message ?? "新增失敗", color: "error" });
            return false;
        } catch (error: unknown) {
            const err = error as {
                data?: { errors?: Record<string, string | string[]>; message?: string };
                message?: string;
            };
            const errData = err?.data;
            if (errData?.errors) {
                Object.entries(errData.errors).forEach(([k, v]) => {
                    errors[k] = Array.isArray(v) ? v.join(", ") : v;
                });
            }
            submitError.value = errData?.message ?? err?.message ?? "新增失敗";
            toast.add({ title: submitError.value, color: "error" });
            return false;
        } finally {
            loading.value = false;
        }
    };

    const updateProduct = async (
        id: number,
        options?: { onSuccess?: () => void }
    ): Promise<boolean> => {
        if (!form.style_num?.trim()) {
            errors.style_num = "請輸入款號";
            return false;
        }
        if (!form.name_tw?.trim()) {
            errors.name_tw = "請輸入中文名稱";
            return false;
        }
        if (!form.name_en?.trim()) {
            errors.name_en = "請輸入英文名稱";
            return false;
        }
        loading.value = true;
        submitError.value = "";
        try {
            const body = {
                id,
                year: form.year === "" || form.year === null ? null : Number(form.year),
                style_num: form.style_num.trim(),
                main_color: form.main_color,
                category_id: form.category_id,
                name_tw: form.name_tw.trim(),
                name_en: form.name_en.trim(),
                color: form.color,
                label: form.label,
                price: form.price.trim(),
                size: form.size.trim(),
                description: form.description.trim(),
                version: form.version.trim(),
                ingredient: form.ingredient.trim(),
                washing: form.washing.trim(),
                other: form.other.trim(),
                content: form.content.trim(),
                sort: form.sort
            };
            const res = await $fetch<{ success: boolean; message?: string }>(
                `${apiBase}/products/update`,
                {
                    method: "POST",
                    body,
                    headers: { "Content-Type": "application/json" },
                    credentials: "include"
                }
            );
            if (res?.success) {
                toast.add({ title: res.message ?? "更新成功", color: "success" });
                options?.onSuccess?.();
                return true;
            }
            toast.add({ title: res?.message ?? "更新失敗", color: "error" });
            return false;
        } catch (error: unknown) {
            const err = error as {
                data?: { errors?: Record<string, string | string[]>; message?: string };
                message?: string;
            };
            const errData = err?.data;
            if (errData?.errors) {
                Object.entries(errData.errors).forEach(([k, v]) => {
                    errors[k] = Array.isArray(v) ? v.join(", ") : v;
                });
            }
            submitError.value = errData?.message ?? err?.message ?? "更新失敗";
            toast.add({ title: submitError.value, color: "error" });
            return false;
        } finally {
            loading.value = false;
        }
    };

    const deleteProduct = async (
        item: ProductItem | ProductListItem | { id: number },
        options?: { onSuccess?: () => void }
    ): Promise<boolean> => {
        const id = item?.id;
        if (id == null) return false;
        try {
            const res = await $fetch<{ success: boolean; message?: string }>(
                `${apiBase}/products/delete`,
                {
                    method: "POST",
                    body: { id },
                    headers: { "Content-Type": "application/json" },
                    credentials: "include"
                }
            );
            if (res?.success) {
                toast.add({ title: res?.message ?? "刪除成功", color: "success" });
                options?.onSuccess?.();
                return true;
            }
            toast.add({ title: res?.message ?? "刪除失敗", color: "error" });
            return false;
        } catch (error: unknown) {
            const err = error as { data?: { message?: string }; message?: string };
            toast.add({
                title: err?.data?.message ?? err?.message ?? "刪除失敗",
                color: "error"
            });
            return false;
        }
    };

    return {
        data,
        loading,
        fetchData,
        getById,
        form,
        errors,
        submitError,
        resetForm,
        loadFormData,
        clearError,
        uploadProductImage,
        addProduct,
        updateProduct,
        deleteProduct
    };
};
