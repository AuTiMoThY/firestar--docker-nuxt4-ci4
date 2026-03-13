<script setup lang="ts">
import type { ProductsLabelItem } from "~/composables/useAppProductsLabel";
import ImageUploadSingle from "~/components/Form/ImageUploadSingle.vue";

type ModalMode = "add" | "edit";

const props = withDefaults(
    defineProps<{
        mode: ModalMode;
        item?: ProductsLabelItem | null;
    }>(),
    { item: null }
);

const emit = defineEmits<{ (e: "added"): void; (e: "updated"): void }>();
const modalOpen = defineModel<boolean>("open", { default: false });

const { public: runtimePublic } = useRuntimeConfig();
const apiBase = runtimePublic.apiBase as string;

const {
    form,
    errors,
    loading,
    submitError,
    clearError,
    resetForm,
    loadFormData,
    addItem,
    updateItem
} = useAppProductsLabel();

const labelImageUploadRef = ref<InstanceType<typeof ImageUploadSingle> | null>(null);

const modalTitle = computed(() =>
    props.mode === "edit" ? "編輯標示" : "新增標示"
);
const submitButtonText = computed(() =>
    props.mode === "edit" ? "更新" : "新增"
);

const handleSubmit = async (event: Event) => {
    await labelImageUploadRef.value?.upload?.();
    if (props.mode === "edit") {
        await updateItem(event, {
            id: props.item!.id,
            closeModalRef: modalOpen,
            onSuccess: () => emit("updated")
        });
    } else {
        await addItem(event, {
            closeModalRef: modalOpen,
            onSuccess: () => emit("added")
        });
    }
};

watch(
    () => modalOpen.value,
    (open) => {
        if (open) {
            if (props.mode === "edit" && props.item) {
                loadFormData(props.item);
            } else {
                resetForm();
            }
        }
    }
);
</script>

<template>
    <UModal
        v-model:open="modalOpen"
        :title="modalTitle"
        description=""
        :close="{ color: 'primary', variant: 'outline', class: 'rounded-full' }">
        <template #body>
            <UForm :state="form" @submit="handleSubmit" class="space-y-4">
                <UFormField
                    label="標示名稱"
                    name="name"
                    :error="errors.name"
                    required>
                    <UInput
                        v-model="form.name"
                        placeholder="請輸入標示名稱（如：吸濕排汗、具透氣性）"
                        size="lg"
                        :disabled="loading"
                        class="w-full"
                        maxlength="150"
                        @input="clearError('name')" />
                </UFormField>
                <ImageUploadSingle
                    ref="labelImageUploadRef"
                    v-model="form.pic"
                    label="圖片"
                    name="pic"
                    :error="errors.pic"
                    :required="mode === 'add'"
                    upload-endpoint="/upload/label"
                    :preview-base-url="`${apiBase}/uploads/label/`"
                    preview-max-height="200px" />
                <UButton
                    type="submit"
                    block
                    size="lg"
                    :loading="loading"
                    :disabled="loading">
                    {{ submitButtonText }}
                </UButton>
                <div v-if="submitError" class="text-sm text-red-500">
                    {{ submitError }}
                </div>
            </UForm>
        </template>
    </UModal>
</template>
