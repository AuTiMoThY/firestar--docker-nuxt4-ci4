<script setup lang="ts">
import type { ProductsColorItem } from "~/composables/useAppProductsColor";
import type { ColorListItem } from "~/composables/useAppColorList";
import ImageUploadSingle from "~/components/Form/ImageUploadSingle.vue";

type ModalMode = "add" | "edit";

const props = withDefaults(
    defineProps<{
        mode: ModalMode;
        item?: ProductsColorItem | null;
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
} = useAppProductsColor();

const { data: colorListData, fetchData: fetchColorList } = useAppColorList();

const colorImageUploadRef = ref<InstanceType<typeof ImageUploadSingle> | null>(null);

const modalTitle = computed(() => (props.mode === "edit" ? "編輯顏色" : "新增顏色"));
const submitButtonText = computed(() => (props.mode === "edit" ? "更新" : "新增"));

/** 顏色清單選項：選後帶入 c_no, c_name */
const colorListOptions = computed(() => {
    const list = (colorListData.value || []) as ColorListItem[];
    return list.map((cl) => ({
        label: `${cl.cl_no} - ${cl.cl_name}`,
        value: cl.cl_no,
        cl_no: cl.cl_no,
        cl_name: cl.cl_name
    }));
});

type ColorListOption = { label: string; value: string; cl_no: string; cl_name: string };

const selectedColorKey = computed({
    get(): ColorListOption | undefined {
        const no = form.c_no;
        if (!no) return undefined;
        return colorListOptions.value.find((o) => o.cl_no === no);
    },
    set(v: ColorListOption | undefined | null) {
        if (!v) return;
        const opt = typeof v === "object" && "cl_no" in v
            ? v
            : colorListOptions.value.find((o) => o.value === v || o.cl_no === (v as string));
        if (opt) {
            form.c_no = opt.cl_no;
            form.c_name = opt.cl_name;
        }
    }
});

const handleSubmit = async (event: Event) => {
    await colorImageUploadRef.value?.upload?.();
    if (props.mode === "edit") {
        await updateItem(event, {
            cId: props.item!.c_id,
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
            fetchColorList();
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
                <UFormField label="選擇顏色" name="c_no" :error="errors.c_no" required>
                    <USelectMenu
                        v-model="selectedColorKey"
                        :items="colorListOptions"
                        value-attribute="value"
                        placeholder="請選擇顏色"
                        class="w-full"
                        :disabled="loading"
                        @input="clearError('c_no')" />
                </UFormField>
                <UFormField label="款號" name="c_stylenum" :error="errors.c_stylenum" required>
                    <UInput
                        v-model="form.c_stylenum"
                        placeholder="請輸入款號"
                        size="lg"
                        :disabled="loading"
                        class="w-full"
                        maxlength="20"
                        @input="clearError('c_stylenum')" />
                </UFormField>
                <UFormField label="顏色名稱" name="c_name" :error="errors.c_name" required>
                    <UInput
                        v-model="form.c_name"
                        placeholder="請輸入顏色名稱"
                        size="lg"
                        disabled
                        class="w-full"
                        maxlength="100" />
                </UFormField>
                <ImageUploadSingle
                    ref="colorImageUploadRef"
                    v-model="form.c_pic"
                    label="圖片"
                    name="c_pic"
                    :error="errors.c_pic"
                    :required="mode === 'add'"
                    upload-endpoint="/upload/color"
                    :preview-base-url="`${apiBase}/uploads/color/`"
                    preview-max-width="100px" />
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
