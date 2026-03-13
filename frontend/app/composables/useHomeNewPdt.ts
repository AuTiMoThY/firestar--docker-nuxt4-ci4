
export interface HomeNewPdtItem {
    id: number;
    product_id: number;
    pic: string;
    sort_order: number;
    style_num?: string;
    name_tw?: string;
    name_en?: string;
    pic_url?: string | null;
    main_color_pic_url?: string | null;
}

type DataResponse = {
    success: boolean;
    data: HomeNewPdtItem[] | null;
    message?: string;
};


export const useHomeNewPdt = () => {
    const { public: runtimePublic } = useRuntimeConfig();
    const apiBase = runtimePublic.apiBase as string;

    const { data: homeNewPdtData } = useAsyncData<DataResponse>(
        "home-new-pdt-list",
        () =>
            $fetch<DataResponse>(`${apiBase}/home-new-pdt/get`).catch(() => ({
                success: false,
                data: null
            }))
    );

    const homeNewPdtList = computed(() => {
        const res = homeNewPdtData.value;
        if (!res?.success || !Array.isArray(res.data)) return [];
        return res.data.map((item) => ({
            id: item.id,
            product_id: item.product_id,
            image: item.pic_url ?? item.main_color_pic_url ?? "",
            link: `/product/${item.product_id}`
        }));
    });

    return {
        homeNewPdtList
    };
}