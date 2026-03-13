export interface FaqPageData {
    content: string;
}

export interface FaqCategory {
    id: number;
    name: string;
    sort_order: number;
}

export interface FaqItem {
    id: number;
    category_id: number;
    title: string;
    content: string;
    sort_order: number;
}

type PageResponse = {
    success: boolean;
    data: FaqPageData | null;
    message?: string;
};

type CategoriesResponse = {
    success: boolean;
    data: FaqCategory[];
    message?: string;
};

type ItemsResponse = {
    success: boolean;
    data: FaqItem[];
    message?: string;
};

export const useAppFaq = () => {
    const { public: runtimePublic } = useRuntimeConfig();
    const apiBase = runtimePublic.apiBase as string;

    const { data: pageData } = useAsyncData<PageResponse>(
        "app-faq-page",
        () =>
            $fetch<PageResponse>(`${apiBase}/app-faq/get`).catch(() => ({
                success: false,
                data: null
            }))
    );

    const { data: categoriesData } = useAsyncData<CategoriesResponse>(
        "app-faq-categories",
        () =>
            $fetch<CategoriesResponse>(`${apiBase}/app-faq-category/get`).catch(
                () => ({ success: false, data: [] })
            )
    );

    const { data: itemsData } = useAsyncData<ItemsResponse>(
        "app-faq-items",
        () =>
            $fetch<ItemsResponse>(`${apiBase}/app-faq-item/get`).catch(() => ({
                success: false,
                data: []
            }))
    );

    return {
        pageData,
        categoriesData,
        itemsData
    };
};
