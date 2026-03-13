<script setup lang="ts">
import ImageUploadSingle from "~/components/Form/ImageUploadSingle.vue";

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
    loadHistoryData,
    resetForm,
    addHistory,
    editHistory
} = useAppHistory();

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

// 圖片上傳元件引用（用於調用上傳方法）
const imageUploadRef = ref<InstanceType<typeof ImageUploadSingle> | null>(null);
// 圖片預覽（base64）
const imagePreview = ref<string | null>(null);

// 載入初始資料
const loadInitialData = (data: any) => {
    if (data) {
        loadHistoryData(Number(data.id));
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
        // 在提交前，先上傳待上傳的圖片（如果有臨時 ID）
        if (form.image && form.image.startsWith("temp_")) {
            const uploadImageSuccess = await imageUploadRef.value?.upload();
            if (!uploadImageSuccess) {
                isSubmitting.value = false;
                return;
            }
            // 上傳完成後，form.image 會自動更新（通過 v-model）
        } else if (!form.image && props.mode === "edit" && props.initialData?.image) {
            // 編輯模式下，如果沒有新上傳的圖片，保持原值
            form.image = props.initialData.image;
        }

        // 提交表單
        let success = false;
        if (props.mode === "edit") {
            const historyId = props.initialData?.id;
            if (!historyId) {
                submitError.value = "缺少歷史記錄 ID";
                isSubmitting.value = false;
                return;
            }
            success = await editHistory(historyId);
        } else {
            // 新增模式：使用 structureId 確保資料對應到正確的單元
            success = await addHistory(props.structureId ?? null);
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

// 處理圖片預覽變化
const handleImagePreviewChange = (preview: string | null) => {
    imagePreview.value = preview;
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
                                {{ mode === "add" ? "新增" : "編輯" }}歷史記錄
                            </h3>
                        </div>
                    </template>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <UFormField
                            label="年份"
                            name="year"
                            :error="errors.year"
                            required>
                            <UInput
                                v-model="form.year"
                                type="number"
                                placeholder="例如 2025"
                                size="lg"
                                :disabled="formLoading"
                                :ui="{ root: 'w-full' }"
                                @update:model-value="clearError('year')" />
                        </UFormField>

                        <UCard :ui="{ body: 'space-y-4' }">
                            <FormStatusField
                                v-model="form.status"
                                label="狀態"
                                name="status"
                                :error="errors.status"
                                :disabled="formLoading" />
                        </UCard>
                    </div>

                    <ImageUploadSingle
                        ref="imageUploadRef"
                        v-model="form.image"
                        label="圖片"
                        name="image"
                        description="建議尺寸：1920x1080"
                        :error="errors.image"
                        :disabled="formLoading"
                        :ui="{ description: 'text-sm text-primary-500' }"
                        @preview-change="handleImagePreviewChange" />

                    <UFormField
                        label="內容"
                        name="content"
                        :error="errors.content">
                        <UTextarea
                            v-model="form.content"
                            placeholder="請輸入內容"
                            :rows="10"
                            :disabled="formLoading"
                            :ui="{ root: 'w-full' }"
                            @update:model-value="clearError('content')" />
                    </UFormField>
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
                        :permission="structureUrl ? `${structureUrl}.edit` : undefined">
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
