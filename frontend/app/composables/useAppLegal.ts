export interface LegalData {
    content: string;
};

type DataResponse = {
    success: boolean;
    data: LegalData | null;
    message?: string;
};


export const useAppLegal = () => {
    const apiBase = useApiBase();

    const { data } = useAsyncData<DataResponse>(
        "app-legal",
        () =>
            $fetch<DataResponse>(`${apiBase}/app-legal/get`).catch(() => ({
                success: false,
                data: null
            }))
    );

    return { data };
}