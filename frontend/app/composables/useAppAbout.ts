export interface AboutData {
    content: string;
};

type DataResponse = {
    success: boolean;
    data: AboutData | null;
    message?: string;
};

export const useAppAbout = () => {
    const { public: runtimePublic } = useRuntimeConfig();
    const apiBase = runtimePublic.apiBase as string;

    const { data } = useAsyncData<DataResponse>(
        "app-about",
        () =>
            $fetch<DataResponse>(`${apiBase}/app-about/get`).catch(() => ({
                success: false,
                data: null
            }))
    );

    return { data };
}