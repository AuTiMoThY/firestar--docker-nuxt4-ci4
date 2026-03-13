<script setup lang="ts">

type ModalMode = "add-root" | "add-sub" | "edit";

const props = withDefaults(
    defineProps<{
        mode: ModalMode;
        parentId?: number | string;
        parentName?: string;
        level?: any;
    }>(),
    { parentId: 0, parentName: undefined, level: undefined }
);

const emit = defineEmits<{ (e: "added"): void; (e: "updated"): void }>();
const modalOpen = defineModel<boolean>("open", { default: false });

const {
    form,
    errors,
    loading,
    submitError,
    clearError,
    resetForm,
    loadFormData,
    addLevel,
    updateLevel
} = useAppProductsCategory();

const modalTitle = computed(() => {
    switch (props.mode) {
        case "add-root":
            return "新增第一層類別";
        case "add-sub":
            return props.parentName ? `新增子類別 (父類別: ${props.parentName})` : "新增子類別";
        case "edit":
            return "編輯類別";
        default:
            return "類別";
    }
});

const submitButtonText = computed(() => {
    switch (props.mode) {
        case "add-root":
            return "新增類別";
        case "add-sub":
            return "新增子類別";
        case "edit":
            return "更新類別";
        default:
            return "提交";
    }
});

const handleSubmit = async (event: Event) => {
    if (props.mode === "edit") {
        await updateLevel(event, {
            levelId: props.level?.id,
            closeModalRef: modalOpen,
            onSuccess: () => emit("updated")
        });
    } else {
        const parentId = props.mode === "add-sub" ? (props.parentId as number) : null;
        form.parent_id = parentId ?? null;
        await addLevel(event, {
            parentId: parentId ?? null,
            closeModalRef: modalOpen,
            onSuccess: () => emit("added")
        });
    }
};

watch(
    () => modalOpen.value,
    (open) => {
        if (open) {
            if (props.mode === "edit" && props.level) {
                loadFormData(props.level);
            } else {
                const parentId = props.mode === "add-sub" ? props.parentId : null;
                resetForm(parentId != null ? Number(parentId) : null);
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
                <UFormField label="類別名稱" name="label" :error="errors.label" required>
                    <UInput
                        v-model="form.label"
                        placeholder="請輸入類別名稱"
                        size="lg"
                        :disabled="loading"
                        class="w-full"
                        @input="clearError('label')" />
                </UFormField>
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
