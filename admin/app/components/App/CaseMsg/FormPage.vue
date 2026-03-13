<script setup lang="ts">
// 明確指定組件名稱，避免與 App/Case/FormPage.vue 的命名衝突
defineOptions({
    name: "AppCaseMsgFormPage"
});

const props = withDefaults(
    defineProps<{
        mode: "add" | "edit";
        initialData?: any;
        loading?: boolean;
        structureId?: number | null;
    }>(),
    {
        loading: false,
        structureId: null
    }
);

const emit = defineEmits<{
    (e: "submit", data: any): void;
}>();

const route = useRoute();
const router = useRouter();
const { resolvePath } = useStructureResolver();
const { getBasePath } = useBasePath();
const basePath = getBasePath(router.currentRoute.value.path);
const pathInfo = resolvePath(basePath);

// 權限檢查
const { hasPermission, isSuperAdmin } = usePermission();
const structureUrl = computed(() => pathInfo.structure?.url);

const canEdit = computed(() => {
    if (!structureUrl.value) return true; // 沒有 URL 時允許編輯（向後兼容）
    return isSuperAdmin() || hasPermission(`${structureUrl.value}.edit`);
});

const {
    form,
    errors,
    clearError,
    validateForm,
    loading: formLoading,
    updateReply,
    updateStatus,
    sendEmail
} = useAppCaseMsg();

// HTML 原始碼預覽開關
const showHtmlCode = ref(false);
// 防止重複提交
const isSubmitting = ref(false);
const isSendingEmail = ref(false);

// 防止在發送郵件後重置回信內容的標記
const isUpdatingAfterSendEmail = ref(false);

// 載入初始資料
const loadInitialData = (data: any) => {
    if (data) {
        // 如果正在發送郵件後的更新過程中，保留當前的回信內容
        if (!isUpdatingAfterSendEmail.value) {
            form.reply = data.reply || "";
        }
        const statusValue = Number(data.status) || 0;
        form.status =
            statusValue === 0 || statusValue === 1 || statusValue === 2
                ? statusValue
                : 0;
    } else {
        if (!isUpdatingAfterSendEmail.value) {
            form.reply = "";
        }
    }
};

// 狀態標籤映射
const statusLabelMap: Record<number, string> = {
    0: "未處理",
    1: "已處理"
};

// 格式化日期時間
const formatDateTime = (dateString: string | null | undefined) => {
    if (!dateString) return "";
    const date = new Date(dateString);
    return date.toLocaleString("zh-TW", {
        year: "numeric",
        month: "2-digit",
        day: "2-digit",
        hour: "2-digit",
        minute: "2-digit",
        second: "2-digit"
    });
};

// 返回列表的路徑（根據載入的資料動態計算）
const backToListPath = computed(() => {
    // 從路徑中提取建案模組路徑
    const path = route.path || "";
    const match = path.match(/^(.+)\/case_msg\/edit\/\d+$/);
    if (match && match[1]) {
        // 如果有載入的表單資料，使用其中的 case_id
        if (props.initialData?.case_id) {
            return `${match[1]}/case_msg/${props.initialData.case_id}`;
        }
        // 如果還沒有載入資料，返回基礎路徑（會在載入後更新）
        return `${match[1]}/case_msg`;
    }
    return "/";
});


// 處理狀態變更
const handleStatusChange = async (value: boolean) => {
    if (!props.initialData?.id) return;

    // 檢查編輯權限
    if (!canEdit.value) {
        return;
    }

    const newStatus = value ? 1 : 0;
    const oldStatus = form.status;

    // 樂觀更新
    form.status = newStatus;

    // 調用 API 更新狀態
    const result = await updateStatus(props.initialData.id, newStatus);

    // 如果更新失敗，回滾狀態
    if (!result.success) {
        form.status = oldStatus;
    }
};

// 表單提交
const handleSubmit = async (event?: Event) => {
    if (event) event.preventDefault();

    if (isSubmitting.value) return;

    // 檢查編輯權限
    if (!canEdit.value) {
        errors.reply = "您沒有權限執行此操作";
        return;
    }

    if (!props.initialData?.id) {
        errors.reply = "缺少預約賞屋表單 ID";
        return;
    }

    isSubmitting.value = true;
    formLoading.value = true;

    try {
        const result = await updateReply(
            props.initialData.id,
            form.reply || ""
        );

        if (result.success) {
            emit("submit", form);
        }
    } catch (error: any) {
        errors.reply = error.message || "更新失敗";
    } finally {
        formLoading.value = false;
        isSubmitting.value = false;
    }
};

const handleSendEmail = async () => {
    if (isSendingEmail.value) return;

    // 檢查編輯權限
    if (!canEdit.value) {
        errors.reply = "您沒有權限執行此操作";
        return;
    }

    if (!props.initialData?.id) {
        errors.reply = "缺少預約賞屋表單 ID";
        return;
    }

    if (!validateForm()) {
        return;
    }

    isSendingEmail.value = true;
    formLoading.value = true;

    try {
        // 先更新回信內容
        const updateResult = await updateReply(
            props.initialData.id,
            form.reply || ""
        );

        if (!updateResult.success) {
            return;
        }

        // 然後發送郵件
        const sendResult = await sendEmail(props.initialData.id);

        if (sendResult.success) {
            // 發送成功後，檢查狀態，如果狀態是未處理，自動更新為已處理
            // 注意：後端 sendEmail 方法已經會自動更新狀態（如果 status == 0），但我們需要同步前端的 form.status
            const currentStatus = form.status;
            const currentReply = form.reply; // 保存當前的回信內容

            // 設置標記，防止 watch 重置回信內容
            isUpdatingAfterSendEmail.value = true;

            if (currentStatus === 0) {
                // 後端已經更新了狀態，我們同步更新前端的 form.status
                form.status = 1;
            }

            // 重新載入資料以確保完全同步，但保留回信內容
            const { loadCaseMsgData } = useAppCaseMsg();
            const updatedData = await loadCaseMsgData(props.initialData.id);
            if (updatedData) {
                // 更新狀態
                const newStatus = Number(updatedData.status);
                if (!isNaN(newStatus)) {
                    form.status = newStatus;
                }

                // 確保回信內容不會被重置
                // 優先使用資料中的回信內容（因為後端已經保存了）
                // 如果資料中沒有但我們有當前的回信內容，保留它
                if (updatedData.reply && updatedData.reply.trim() !== "") {
                    form.reply = updatedData.reply;
                } else if (currentReply && currentReply.trim() !== "") {
                    // 如果資料中沒有回信內容，但我們有當前的回信內容，保留它
                    form.reply = currentReply;
                }

                // 更新 initialData（觸發 watch 時會使用更新後的資料）
                if (props.initialData) {
                    Object.assign(props.initialData, {
                        status: newStatus,
                        reply: form.reply
                    });
                }
            }

            // 清除標記
            await nextTick();
            isUpdatingAfterSendEmail.value = false;
        }
    } catch (error: any) {
        errors.reply = error.message || "發送郵件失敗";
    } finally {
        formLoading.value = false;
        isSendingEmail.value = false;
    }
};

// 監聽 initialData 變化
watch(
    () => props.initialData,
    (data) => {
        if (data) {
            loadInitialData(data);
        }
    },
    { immediate: true, deep: true }
);

// 初始化時重置表單（僅在新增模式）
onMounted(() => {
    if (props.mode === "add" && !props.initialData) {
        form.reply = "";
    }
});

// 暴露方法給父組件
defineExpose({
    loading: formLoading,
    submit: handleSubmit
});
</script>

<template>
    <PageLoading v-if="formLoading" />
    <template v-else>
        <UForm :state="form" @submit="handleSubmit" class="">
            <section class="frm-bd grid grid-cols-1 gap-4">
                <!-- 表單訊息（只讀） -->
                <UCard :ui="{ body: 'space-y-4' }">
                    <template #header>
                        <h3 class="text-lg font-semibold">表單訊息</h3>
                    </template>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <UFormField label="姓名" name="name">
                            <UInput
                                :model-value="initialData?.name || ''"
                                disabled
                                size="lg"
                                class="w-full cursor-not-allowed! opacity-60! bg-gray-50! dark:bg-gray-800!" />
                        </UFormField>

                        <UFormField label="電話" name="phone">
                            <UInput
                                :model-value="initialData?.phone || ''"
                                disabled
                                size="lg"
                                class="w-full cursor-not-allowed! opacity-60! bg-gray-50! dark:bg-gray-800!" />
                        </UFormField>

                        <UFormField label="信箱" name="email">
                            <UInput
                                :model-value="initialData?.email || ''"
                                disabled
                                size="lg"
                                class="w-full cursor-not-allowed! opacity-60! bg-gray-50! dark:bg-gray-800!" />
                        </UFormField>
                    </div>

                    <UFormField label="留言" name="message">
                        <UTextarea
                            :model-value="initialData?.message || ''"
                            disabled
                            autoresize
                            size="lg"
                            :rows="5"
                            class="w-full !cursor-not-allowed !opacity-60 !bg-gray-50 dark:!bg-gray-800" />
                    </UFormField>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <UFormField label="提交時間" name="created_at">
                            <UInput
                                :model-value="
                                    formatDateTime(initialData?.created_at)
                                "
                                disabled
                                size="lg"
                                class="w-full cursor-not-allowed! opacity-60! bg-gray-50! dark:bg-gray-800!" />
                        </UFormField>
                    </div>
                </UCard>

                <!-- 回信 -->
                <UCard :ui="{ body: 'space-y-4' }">
                    <template #header>
                        <h3 class="text-lg font-semibold">回信</h3>
                    </template>
                    <UFormField label="處理狀態" name="status">
                        <template v-if="canEdit">
                            <UCheckbox
                                :model-value="form.status === 1"
                                :label="statusLabelMap[form.status] || '未處理'"
                                :disabled="formLoading"
                                @update:model-value="
                                    (value) => {
                                        if (typeof value === 'boolean') {
                                            handleStatusChange(value);
                                        }
                                    }
                                " />
                        </template>
                        <template v-else>
                            <UBadge
                                :color="
                                    form.status === 1 ? 'success' : 'warning'
                                "
                                variant="soft"
                                :label="
                                    statusLabelMap[form.status] || '未處理'
                                " />
                        </template>
                    </UFormField>

                    <UFormField
                        label="回信內容"
                        name="reply"
                        :error="errors.reply">
                        <template v-if="canEdit">
                            <div class="space-y-2">
                                <div class="flex justify-end">
                                    <UButton
                                        :icon="
                                            showHtmlCode
                                                ? 'i-lucide-code'
                                                : 'i-lucide-eye'
                                        "
                                        :label="
                                            showHtmlCode
                                                ? '顯示編輯器'
                                                : '顯示 HTML 原始碼'
                                        "
                                        color="neutral"
                                        variant="outline"
                                        size="sm"
                                        @click="showHtmlCode = !showHtmlCode" />
                                </div>
                                <div v-if="!showHtmlCode">
                                    <TiptapEditor
                                        :model-value="form.reply || ''"
                                        @update:model-value="(value: string) => {
                                            form.reply = value;
                                        }" />
                                </div>
                                <div v-else class="relative">
                                    <CodeEditor
                                        :model-value="form.reply || ''"
                                        :disabled="formLoading"
                                        @update:model-value="(value: string) => {
                                            form.reply = value;
                                            clearError('reply');
                                        }" />
                                </div>
                            </div>
                        </template>
                        <template v-else>
                            <div
                                v-if="form.reply"
                                class="p-4 bg-gray-50 dark:bg-gray-800 rounded-lg border prose prose-sm max-w-none"
                                v-html="form.reply" />
                            <div v-else class="p-4 text-gray-400 text-sm">
                                尚未回信
                            </div>
                        </template>
                    </UFormField>
                </UCard>
            </section>
            <section class="frm-ft">
                <div v-if="errors.reply" class="mt-4 text-sm text-red-500">
                    {{ errors.reply }}
                </div>

                <div class="mt-6 flex gap-4 justify-end">
                    <UButton
                        type="button"
                        color="neutral"
                        variant="ghost"
                        :disabled="formLoading"
                        :to="backToListPath"
                        label="取消" />
                    <PermissionGuard
                        :permission="
                            structureUrl ? `${structureUrl}.edit` : undefined
                        ">
                        <UButton
                            type="button"
                            color="primary"
                            icon="lucide:send"
                            :loading="formLoading || isSendingEmail"
                            :disabled="
                                formLoading || isSendingEmail || isSubmitting
                            "
                            @click="handleSendEmail()"
                            label="發送信件" />
                    </PermissionGuard>
                    <PermissionGuard
                        :permission="
                            structureUrl ? `${structureUrl}.edit` : undefined
                        ">
                        <UButton
                            type="button"
                            color="success"
                            icon="lucide:save"
                            :loading="formLoading || isSubmitting"
                            :disabled="formLoading || isSubmitting"
                            @click="handleSubmit()"
                            label="更新" />
                    </PermissionGuard>
                </div>
            </section>
        </UForm>
    </template>
</template>
