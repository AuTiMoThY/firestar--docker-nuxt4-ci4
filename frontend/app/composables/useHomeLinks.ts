export interface HomeLinkItem {
    id: number;
    title: string;
    url: string;
    image_path: string;
    sort_order: number;
    image_url?: string;
}

type DataResponse = {
    success: boolean;
    data: HomeLinkItem[] | null;
    message?: string;
};

export const useHomeLinks = () => {
    const { public: runtimePublic } = useRuntimeConfig();
    const apiBase = runtimePublic.apiBase as string;

    const { data: homeLinksData } = useAsyncData<DataResponse>(
        "home-links",
        () =>
            $fetch<DataResponse>(`${apiBase}/home-links/get`).catch(() => ({
                success: false,
                data: null
            }))
    );

    const homeLinksList = computed(() => {
        const res = homeLinksData.value;
        if (!res?.success || !Array.isArray(res.data)) return [];
        return res.data.map((item) => ({
            id: item.id,
            image: item.image_url ?? "",
            link: item.url
        }));
    });

    return {
        homeLinksList
    };
}