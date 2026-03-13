<script setup lang="ts">
import type { ColorListItem } from "~/composables/useAppColorList";

type ModalMode = "add" | "edit";

const props = withDefaults(
    defineProps<{
        mode: ModalMode;
        item?: ColorListItem | null;
    }>(),
    { item: null }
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
    addItem,
    updateItem
} = useAppColorList();

const modalTitle = computed(() => (props.mode === "edit" ? "編輯顏色" : "新增顏色"));
const submitButtonText = computed(() => (props.mode === "edit" ? "更新" : "新增"));

const handleSubmit = async (event: Event) => {
    if (props.mode === "edit") {
        await updateItem(event, {
            clId: props.item!.cl_id,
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
                <UFormField label="顏色編號" name="cl_no" :error="errors.cl_no" required>
                    <UInput
                        v-model="form.cl_no"
                        placeholder="請輸入顏色編號"
                        size="lg"
                        :disabled="loading"
                        class="w-full"
                        maxlength="10"
                        @input="clearError('cl_no')" />
                </UFormField>
                <UFormField label="顏色名稱" name="cl_name" :error="errors.cl_name" required>
                    <UInput
                        v-model="form.cl_name"
                        placeholder="請輸入顏色名稱"
                        size="lg"
                        :disabled="loading"
                        class="w-full"
                        maxlength="100"
                        @input="clearError('cl_name')" />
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
