export type StoreArea = "north" | "middle" | "south" | "east" | "islands";

export interface StoreRow {
    id?: number;
    area: string;
    store: string;
    addr: string;
    phone: string;
    sort_order?: number;
}

type ApiResponse = {
    success: boolean;
    data?: StoreRow[];
    message?: string;
};

export const useAppStore = () => {
    const { public: runtimePublic } = useRuntimeConfig();
    const apiBase = runtimePublic.apiBase as string;

    const storeList = ref<StoreRow[]>([]);
    const loading = ref(false);

    const fetchStores = async (area: StoreArea) => {
        loading.value = true;
        try {
            const res = await $fetch<ApiResponse>(
                `${apiBase}/app-store/get?area=${encodeURIComponent(area)}`
            );
            if (res?.success && Array.isArray(res.data)) {
                storeList.value = res.data;
            } else {
                storeList.value = [];
            }
        } catch {
            storeList.value = [];
        } finally {
            loading.value = false;
        }
    };

    return { storeList, loading, fetchStores };
};
