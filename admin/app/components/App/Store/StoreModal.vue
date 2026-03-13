<script setup lang="ts">
import type { StoreItem, StoreArea } from "~/composables/useAppStore";
import { STORE_AREA_OPTIONS } from "~/composables/useAppStore";

type ModalMode = "add" | "edit";

const props = withDefaults(
    defineProps<{
        mode: ModalMode;
        item?: StoreItem | null;
        defaultArea?: string;
    }>(),
    { item: null, defaultArea: "north" }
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
} = useAppStore();

const modalTitle = computed(() => (props.mode === "edit" ? "編輯經銷據點" : "新增經銷據點"));
const submitButtonText = computed(() => (props.mode === "edit" ? "更新" : "新增"));

/** USelectMenu 綁定選項物件，與 form.area 雙向同步 */
const areaSelect = computed({
    get: () => STORE_AREA_OPTIONS.find((o) => o.value === form.area) ?? undefined,
    set: (v: { value: StoreArea; label: string } | undefined) => {
        form.area = v?.value ?? "north";
    }
});

const handleSubmit = async (event: Event) => {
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
                if (props.defaultArea) {
                    form.area = props.defaultArea as "north" | "middle" | "south" | "east" | "islands";
                }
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
                <UFormField label="地區" name="area" required>
                    <USelectMenu
                        v-model="areaSelect"
                        :items="STORE_AREA_OPTIONS"
                        value-attribute="value"
                        option-attribute="label"
                        placeholder="請選擇地區"
                        class="w-full" />
                </UFormField>
                <UFormField label="門市名稱" name="store" :error="errors.store" required>
                    <UInput
                        v-model="form.store"
                        placeholder="請輸入門市名稱"
                        size="lg"
                        :disabled="loading"
                        class="w-full"
                        maxlength="200"
                        @input="clearError('store')" />
                </UFormField>
                <UFormField label="地址" name="addr" :error="errors.addr">
                    <UInput
                        v-model="form.addr"
                        placeholder="請輸入地址"
                        size="lg"
                        :disabled="loading"
                        class="w-full"
                        maxlength="500"
                        @input="clearError('addr')" />
                </UFormField>
                <UFormField label="電話" name="phone" :error="errors.phone">
                    <UInput
                        v-model="form.phone"
                        placeholder="請輸入電話"
                        size="lg"
                        :disabled="loading"
                        class="w-full"
                        maxlength="50"
                        @input="clearError('phone')" />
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
