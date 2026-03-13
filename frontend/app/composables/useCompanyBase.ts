/**
 * 前台用：取得公司基本資料（不需登入，僅讀取）
 * 與 admin 的 useCompanyBase 不同：不帶 JWT、不寫入，僅 GET
 */

type CompanyBase = {
    name?: string;
    description?: string;
    copyright?: string;
    zipcode?: string;
    city?: string;
    district?: string;
    address?: string;
    phone?: string;
    fax?: string;
    email?: string;
    // 其他欄位如有需要再補
};

type CompanyBaseResponse = {
    success: boolean;
    data: CompanyBase | null;
    message?: string;
};


export const useCompanyBase = () => {
    const { public: runtimePublic } = useRuntimeConfig();
    const apiBase = runtimePublic.apiBase as string;

    const { data } = useAsyncData<CompanyBaseResponse>(
        "company-base",
        () =>
            $fetch<CompanyBaseResponse>(`${apiBase}/company-base/get`).catch(() => ({
                success: false,
                data: null
            }))
    );

    return { data };
};
