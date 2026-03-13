<script setup lang="ts">
import { useAppVideo } from "~/composables/useAppVideo";

const router = useRouter();
const props = withDefaults(
    defineProps<{
        mode: "add" | "edit";
        initialData?: any;
        loading?: boolean;
        structureId?: number | null;
        structureInfo?: any;
    }>(),
    {
        loading: false,
        structureId: null,
        structureInfo: null
    }
);

const emit = defineEmits<{
    (e: "submit", data: any): void;
}>();

const {
    form,
    errors,
    loading: formLoading,
    submitError,
    clearError,
    fetchVideoById,
    resetForm,
    addVideo,
    editVideo
} = useAppVideo();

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

// 載入初始資料
const loadInitialData = (data: any) => {
    if (data) {
        fetchVideoById(Number(data.id));
    } else {
        resetForm();
    }
};

// 防止重複提交
const isSubmitting = ref(false);

// 表單提交
const handleSubmit = async (event?: Event) => {
    if (event) event.preventDefault();

    if (isSubmitting.value) return;

    // 檢查編輯權限
    if (!canEdit.value) {
        submitError.value = "您沒有權限執行此操作";
        return;
    }

    isSubmitting.value = true;
    try {
        // 提交表單
        let success = false;
        if (props.mode === "edit") {
            const videoId = props.initialData?.id;
            if (!videoId) {
                submitError.value = "缺少ID";
                isSubmitting.value = false;
                return;
            }
            success = await editVideo(videoId);
        } else {
            // 新增模式：使用 structureId 確保資料對應到正確的單元
            success = await addVideo(props.structureId ?? null);
            if (success) {
                setTimeout(() => {
                    router.push(`/${pathInfo.structure?.url}`);
                }, 1000);
            }
        }

        if (success) {
            emit("submit", form);
        }
    } finally {
        isSubmitting.value = false;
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
                <UCard :ui="{ body: 'space-y-4' }">
                    <template #header>
                        <div class="flex items-center justify-between">
                            <h3 class="text-lg font-semibold">
                                {{ mode === "add" ? "新增" : "編輯" }}影音專區
                            </h3>
                        </div>
                    </template>

                    <div
                        class="grid grid-cols-1 md:grid-cols-2 gap-4 items-start">
                        <div class="space-y-4">
                            <UFormField
                                label="標題"
                                name="title"
                                :error="errors.title"
                                required>
                                <UInput
                                    v-model="form.title"
                                    type="text"
                                    placeholder="請輸入標題"
                                    size="lg"
                                    :disabled="formLoading"
                                    :ui="{ root: 'w-full' }"
                                    @update:model-value="clearError('title')" />
                            </UFormField>

                            <UFormField
                                label="小字"
                                name="text"
                                :error="errors.text"
                                required>
                                <UInput
                                    v-model="form.text"
                                    type="text"
                                    placeholder="小字"
                                    size="lg"
                                    :disabled="formLoading"
                                    :ui="{ root: 'w-full' }"
                                    @update:model-value="clearError('text')" />
                            </UFormField>
                            <UFormField
                                label="影片連結"
                                name="url"
                                help="點擊'分享 -> 複製底下網址' 貼上該網址即可，例如：https://youtu.be/QsByUWXPcrA?si=cqIwq3cG5_df9Lpe"
                                :error="errors.url"
                                required>
                                <UInput
                                    v-model="form.url"
                                    type="text"
                                    placeholder="請輸入影片連結"
                                    size="lg"
                                    :disabled="formLoading"
                                    :ui="{ root: 'w-full' }" />
                            </UFormField>
                        </div>

                        <UCard :ui="{ body: 'space-y-4' }">
                            <FormStatusField
                                v-model="form.status"
                                label="狀態"
                                name="status"
                                :error="errors.status"
                                :disabled="formLoading" />
                        </UCard>
                    </div>
                </UCard>
            </section>

            <section class="frm-ft">
                <div v-if="submitError" class="mt-4 text-sm text-red-500">
                    {{ submitError }}
                </div>

                <div class="mt-6 flex gap-4 justify-end">
                    <UButton
                        type="button"
                        color="neutral"
                        variant="ghost"
                        :disabled="formLoading"
                        :to="`/${pathInfo.structure?.url}`"
                        label="取消" />
                    <PermissionGuard
                        :permission="
                            structureUrl ? `${structureUrl}.edit` : undefined
                        ">
                        <UButton
                            type="button"
                            color="success"
                            icon="i-lucide-save"
                            :loading="formLoading || isSubmitting"
                            :disabled="formLoading || isSubmitting"
                            @click="handleSubmit()"
                            :label="mode === 'add' ? '新增' : '更新'" />
                    </PermissionGuard>
                </div>
            </section>
        </UForm>
    </template>
</template>
