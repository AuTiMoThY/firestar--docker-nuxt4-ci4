export interface ProductCategoryNode {
    id: number | string;
    label: string;
    parent_id?: number | null;
    sort_order?: number;
    children?: ProductCategoryNode[];
}

type DataResponse = {
    success: boolean;
    data: ProductCategoryNode[] | null;
    message?: string;
};

export const useProductsCategoryTree = () => {
    const { public: runtimePublic } = useRuntimeConfig();
    const apiBase = runtimePublic.apiBase as string;

    const { data: categoryTreeData, pending: loading } = useAsyncData<DataResponse>(
        "products-category-tree",
        () =>
            $fetch<DataResponse>(`${apiBase}/products-category/get?tree=1`).catch(() => ({
                success: false,
                data: null
            }))
    );

    const data = computed(() => {
        const res = categoryTreeData.value;
        if (res == null) return null;
        if (!res.success || !Array.isArray(res.data)) return [];
        return res.data.filter(Boolean);
    });

    return {
        data,
        loading
    };
};
