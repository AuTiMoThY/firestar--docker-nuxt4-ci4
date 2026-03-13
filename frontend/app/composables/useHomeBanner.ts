export type BannerLinkType = "" | "product" | "custom";

export interface BannerItem {
    id: number;
    position: number;
    pic: string;
    pic_m: string;
    sort_order: number;
    link_type?: BannerLinkType;
    link_product_id?: number;
    link_url?: string;
    pic_url?: string;
    pic_m_url?: string;
}

type DataResponse = {
    success: boolean;
    data: BannerItem[] | null;
    message?: string;
};


export const BANNER_POSITION_TOP = 1;
export const BANNER_POSITION_BOTTOM = 2;

export const useHomeBanner = () => {
    const { public: runtimePublic } = useRuntimeConfig();
    const apiBase = runtimePublic.apiBase as string;

    const { data: bannerTopData } = useAsyncData<DataResponse>(
        "home-banner-top",
        () =>
            $fetch<DataResponse>(`${apiBase}/home-banner/get?position=${BANNER_POSITION_TOP}`).catch(() => ({
                success: false,
                data: null
            }))
    );

    /** 依 API 回傳組出給模板用的 banner 列表（含完整圖片 URL 與連結） */
    const bannerTopList = computed(() => {
        const res = bannerTopData.value;
        if (!res?.success || !Array.isArray(res.data)) return [];
        return res.data.map((item) => ({
            id: item.id,
            image: item.pic_url ?? "",
            image_mobile: item.pic_m_url ?? "",
            link: getBannerLink(item)
        }));
    });

    const { data: bannerBottomData } = useAsyncData<DataResponse>(
        "home-banner-bottom",
        () =>
            $fetch<DataResponse>(`${apiBase}/home-banner/get?position=${BANNER_POSITION_BOTTOM}`).catch(() => ({
                success: false,
                data: null
            }))
    );

    const bannerBottomList = computed(() => {
        const res = bannerBottomData.value;
        if (!res?.success || !Array.isArray(res.data)) return [];
        return res.data.map((item) => ({
            id: item.id,
            image: item.pic_url ?? "",
            image_mobile: item.pic_m_url ?? "",
            link: getBannerLink(item)
        }));
    });

    const getBannerLink = (item: {
        link_type?: string;
        link_url?: string;
        link_product_id?: number;
    }): string => {
        if (item.link_type === "custom" && item.link_url) return item.link_url;
        if (item.link_type === "product" && item.link_product_id) {
            return `/product/${item.link_product_id}`;
        }
        return "#";
    }
    return {
        bannerTopList,
        bannerBottomList
    }
}