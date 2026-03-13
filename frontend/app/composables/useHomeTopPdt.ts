export interface HomeTopPdtItem {
    id: number;
    product_id: number;
    sort_order: number;
    custom_pic: string;
    style_num?: string;
    name_tw?: string;
    name_en?: string;
    pic_url?: string | null;
}

type DataResponse = {
    success: boolean;
    data: HomeTopPdtItem[] | null;
    message?: string;
};

export const useHomeTopPdt = () => {
    const { public: runtimePublic } = useRuntimeConfig();
    const apiBase = runtimePublic.apiBase as string;

    const { data: homeTopPdtData } = useAsyncData<DataResponse>(
        "home-top-pdt-list",
        () =>
            $fetch<DataResponse>(`${apiBase}/home-top-pdt/get`).catch(() => ({
                success: false,
                data: null
            }))
    );

    const homeTopPdtList = computed(() => {
        const res = homeTopPdtData.value;
        if (!res?.success || !Array.isArray(res.data)) return [];
        return res.data.map((item) => ({
            id: item.id,
            product_id: item.product_id,
            image: item.custom_pic == "" ? item.pic_url : item.custom_pic,
            link: `/product/${item.product_id}`
        }));
    });

    return {
        homeTopPdtList
    };
}