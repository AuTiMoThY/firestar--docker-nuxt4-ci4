export const useAppLegal = () => {
    const { public: runtimePublic } = useRuntimeConfig();
    const apiBase = runtimePublic.apiBase;
    const toast = useToast();

    const data = useState<any | null>("app-legal-data", () => null);
    const loading = useState("app-legal-loading", () => false);
    const submitError = ref("");

    const form = reactive<{ content: string }>({
        content: "",
    });

    const fetchData = async () => {
        loading.value = true;
        try {
            const res = await $fetch<{
                success: boolean;
                data: any | null;
                message?: string;
            }>(`${apiBase}/app-legal/get`, {
                method: "GET",
                credentials: "include",
            });
            if (res?.success) {
                data.value = res.data;
                form.content = res.data?.content ?? "";
            } else {
                toast.add({ title: res.message || "取得資料失敗", color: "error" });
            }
        } catch (error: any) {
            console.error("fetchData error", error);
            toast.add({ title: error.message || "取得資料失敗", color: "error" });
        } finally {
            loading.value = false;
        }
    };

    const save = async () => {
        loading.value = true;
        submitError.value = "";
        try {
            const response = await $fetch<{ success: boolean; message: string }>(
                `${apiBase}/app-legal/save`,
                {
                    method: "POST",
                    body: { content: form.content },
                    headers: { "Content-Type": "application/json" },
                    credentials: "include",
                }
            );
            if (response.success) {
                toast.add({ title: response.message, color: "success" });
                await fetchData();
                return true;
            }
            toast.add({ title: response.message, color: "error" });
            return false;
        } catch (error: any) {
            const msg = error?.data?.message || error?.message || "儲存失敗";
            submitError.value = msg;
            toast.add({ title: msg, color: "error" });
            return false;
        } finally {
            loading.value = false;
        }
    };

    return {
        data,
        loading,
        form,
        submitError,
        fetchData,
        save,
    };
};
