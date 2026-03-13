export interface BicycleCategoryItem {
    id: number;
    name: string;
    custom_link: string;
    sort: number;
}

type DataResponse = {
    success: boolean;
    data: BicycleCategoryItem[] | null;
    message?: string;
};

export const useAppBicycleCategory = () => {
    const { public: runtimePublic } = useRuntimeConfig();
    const apiBase = runtimePublic.apiBase as string;

    const { data: bicycleCategoryData } = useAsyncData<DataResponse>(
        "bicycle-category-list",
        () =>
            $fetch<DataResponse>(`${apiBase}/bicycle-category/get`).catch(() => ({
                success: false,
                data: null
            }))
    );

    const bicycleCategoryList = computed(() => {
        const res = bicycleCategoryData.value;
        if (!res?.success || !Array.isArray(res.data)) return [];
        return res.data.map((item) => ({
            id: item.id,
            name: item.name,
            custom_link: item.custom_link,
            sort: item.sort
        }));
    });

    return {
        bicycleCategoryList
    };
};