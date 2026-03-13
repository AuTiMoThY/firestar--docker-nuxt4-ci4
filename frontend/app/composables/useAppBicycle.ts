import type { MaybeRefOrGetter } from "vue";
import { toValue } from "vue";
export interface BicycleItem {
    id: number;
    cover: string | null;
    image: string | null;
    category_id: number;
    sort: number;
    cover_url?: string;
    image_url?: string;
}


type DataResponse = {
    success: boolean;
    data: BicycleItem[] | null;
    message?: string;
};

export const useAppBicycle = (categoryId: MaybeRefOrGetter<number | null | undefined>) => {
    const { public: runtimePublic } = useRuntimeConfig();
    const apiBase = runtimePublic.apiBase as string;
    const id = computed(() => toValue(categoryId));

    const { data: bicycleData } = useAsyncData<DataResponse>(
        () => `bicycle-list-by-category-id-${id.value ?? "none"}`,
        () => {
            const cid = id.value;
            if (cid == null || cid === 0) {
                return Promise.resolve({ success: false, data: null });
            }
            return $fetch<DataResponse>(
                `${apiBase}/bicycle/get-by-category-id?category_id=${cid}`
            ).catch(() => ({ success: false, data: null }));
        },
        { watch: [id] }
    );

    const bicycleList = computed(() => {
        const res = bicycleData.value;
        if (res == null) return null;
        if (!res.success || !Array.isArray(res.data)) return [];
        return res.data.filter(Boolean);
    });

    return {
        bicycleList
    };
}