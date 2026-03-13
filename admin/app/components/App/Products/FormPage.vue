<script setup lang="ts">
import type { ProductColorItem } from "~/composables/useAppProducts";
import ImageUploadSingle from "~/components/Form/ImageUploadSingle.vue";

const props = withDefaults(
    defineProps<{
        mode: "add" | "edit";
        initialData?: any;
        loading?: boolean;
    }>(),
    { loading: false }
);

const emit = defineEmits<{
    (e: "submit", data: any): void;
}>();

const router = useRouter();
const { public: runtimePublic } = useRuntimeConfig();
const apiBase = runtimePublic.apiBase;

const {
    form,
    errors,
    loading: formLoading,
    submitError,
    clearError,
    loadFormData,
    resetForm,
    addProduct,
    updateProduct,
    getById
} = useAppProducts();

const { data: categoryData, fetchData: fetchCategories } =
    useAppProductsCategory();
const { data: productsColorData, fetchData: fetchProductsColor } =
    useAppProductsColor();
const { data: labelData, fetchData: fetchLabels } = useAppProductsLabel();

const isSubmitting = ref(false);

const yearOptions = computed(() => {
    const y = new Date().getFullYear();
    const arr: { value: number | null; label: string }[] = [
        { value: null, label: "請選擇" }
    ];
    for (let i = y; i >= 1997; i--) arr.push({ value: i, label: String(i) });
    return arr;
});

const labelOptions = computed(() =>
    (labelData.value || []).map((item: any) => ({
        value: item.id,
        label: item.name
    }))
);

/** 顏色選項：顯示款號-色號 - 顏色名稱（款號來自 form.style_num） */
const colorOptions = computed(() => {
    const list = productsColorData.value || [];
    const styleNum = (form.style_num || "").toString().trim();
    const prefix = styleNum ? `${styleNum}-` : "";
    return list.map((c: any) => ({
        value: c.c_id,
        label: `${c.c_no ?? c.c_id} - ${c.c_name ?? ""} (${c.c_stylenum ?? ""})`,
    }));
});

/** 分類列：每列為 3 層選單，最終送出第三層 id 組成 category_id */
interface CategoryRow {
    level1_id: number | null;
    level2_id: number | null;
    level3_id: number | null;
}
const categoryRows = ref<CategoryRow[]>([
    { level1_id: null, level2_id: null, level3_id: null }
]);

const categoryTree = computed(() => categoryData.value || []);

/** 從樹建立 id -> [第一層id, 第二層id, 第三層id] 的對照（用於編輯時還原選中的分類列） */
function buildCategoryIdToPathIds(
    nodes: any[],
    parentIds: number[] = []
): Record<number, number[]> {
    const map: Record<number, number[]> = {};
    if (!nodes?.length) return map;
    for (const node of nodes) {
        const id = node?.id != null ? Number(node.id) : null;
        const pathIds = id != null ? [...parentIds, id] : parentIds;
        if (id != null) map[id] = pathIds;
        if (node?.children?.length) {
            Object.assign(
                map,
                buildCategoryIdToPathIds(node.children, pathIds)
            );
        }
    }
    return map;
}

function findNodeById(nodes: any[], id: number | null): any {
    if (id == null || !nodes?.length) return null;
    for (const node of nodes) {
        if (Number(node?.id) === id) return node;
        const found = findNodeById(node?.children || [], id);
        if (found) return found;
    }
    return null;
}

/** 第一層選項（根節點） */
const level1Options = computed(() =>
    (categoryTree.value || []).map((n: any) => ({
        value: Number(n.id),
        label: n?.label ?? ""
    }))
);

/** 依列取得第二層選項（該列第一層的 children） */
function getLevel2Options(row: CategoryRow) {
    if (row.level1_id == null) return [];
    const node = findNodeById(categoryTree.value, row.level1_id);
    return (node?.children || []).map((n: any) => ({
        value: Number(n.id),
        label: n?.label ?? ""
    }));
}

/** 依列取得第三層選項（該列第二層的 children） */
function getLevel3Options(row: CategoryRow) {
    if (row.level2_id == null) return [];
    const node = findNodeById(categoryTree.value, row.level2_id);
    return (node?.children || []).map((n: any) => ({
        value: Number(n.id),
        label: n?.label ?? ""
    }));
}

/** 將 category_id 字串同步到 categoryRows（編輯時載入用） */
function syncCategoryRowsFromCategoryId() {
    const ids = (form.category_id || "")
        .split(",")
        .map((s) => s.trim())
        .filter(Boolean)
        .map(Number);
    if (ids.length === 0) {
        categoryRows.value = [
            { level1_id: null, level2_id: null, level3_id: null }
        ];
        return;
    }
    const idToPath = buildCategoryIdToPathIds(categoryTree.value);
    categoryRows.value = ids.map((id) => {
        const path = idToPath[id];
        if (!path?.length)
            return { level1_id: null, level2_id: null, level3_id: id };
        const [l1, l2, l3] = path;
        return {
            level1_id: l1 ?? null,
            level2_id: l2 ?? null,
            level3_id: l3 ?? id
        };
    });
}

/** 將 categoryRows 同步到 form.category_id（送出前用） */
function syncCategoryIdFromRows() {
    form.category_id = categoryRows.value
        .map((r) => r.level3_id)
        .filter((id): id is number => id != null)
        .join(",");
}

const addCategoryRow = () => {
    categoryRows.value.push({
        level1_id: null,
        level2_id: null,
        level3_id: null
    });
    syncCategoryIdFromRows();
};

const removeCategoryRow = (index: number) => {
    categoryRows.value.splice(index, 1);
    if (categoryRows.value.length === 0) {
        categoryRows.value = [
            { level1_id: null, level2_id: null, level3_id: null }
        ];
    }
    syncCategoryIdFromRows();
};

/** 標示列：每列選一個標示，最終送出 id 組成 form.label（逗號分隔） */
const labelRows = ref<(number | null)[]>([null]);

/** 將 form.label 字串同步到 labelRows（編輯時載入用）
 * 支援兩種格式：逗號分隔 "3,1,2" 或 JSON 陣列 "[3,1,2]"（DB 可能存後者）
 */
function syncLabelRowsFromLabel() {
    const raw = (form.label || "").trim();
    let ids: number[] = [];
    if (raw.startsWith("[") && raw.endsWith("]")) {
        try {
            const arr = JSON.parse(raw);
            if (Array.isArray(arr)) {
                ids = arr.map((x: unknown) => Number(x)).filter((n) => !Number.isNaN(n));
            }
        } catch {
            // 解析失敗則用下方 split 邏輯
        }
    }
    if (ids.length === 0) {
        ids = raw
            .split(",")
            .map((s) => s.trim())
            .filter(Boolean)
            .map(Number)
            .filter((n) => !Number.isNaN(n));
    }
    if (ids.length === 0) {
        labelRows.value = [null];
        return;
    }
    labelRows.value = [...ids];
}

/** 將 labelRows 同步到 form.label */
function syncLabelFromRows() {
    form.label = labelRows.value
        .filter((id): id is number => id != null)
        .join(",");
}

const addLabelRow = () => {
    labelRows.value.push(null);
    syncLabelFromRows();
};

const removeLabelRow = (index: number) => {
    labelRows.value.splice(index, 1);
    if (labelRows.value.length === 0) labelRows.value = [null];
    syncLabelFromRows();
};

const onLabelChange = (index: number, val: number | null) => {
    const row = labelRows.value[index];
    if (row === undefined) return;
    labelRows.value[index] = val;
    syncLabelFromRows();
};

const onCategoryLevel1Change = (index: number, val: number | null) => {
    const row = categoryRows.value[index];
    if (!row) return;
    row.level1_id = val;
    row.level2_id = null;
    row.level3_id = null;
    syncCategoryIdFromRows();
};

const onCategoryLevel2Change = (index: number, val: number | null) => {
    const row = categoryRows.value[index];
    if (!row) return;
    row.level2_id = val;
    row.level3_id = null;
    syncCategoryIdFromRows();
};

const onCategoryLevel3Change = (index: number, val: number | null) => {
    const row = categoryRows.value[index];
    if (!row) return;
    row.level3_id = val;
    syncCategoryIdFromRows();
};

const addColorRow = () => {
    form.color.push({ color_id: 0, color_pic: "" });
};

const removeColorRow = (index: number) => {
    form.color.splice(index, 1);
    if (
        form.main_color !== null &&
        !form.color.some((c) => c.color_id === form.main_color)
    ) {
        form.main_color = form.color[0]?.color_id ?? null;
    }
};

const onColorSelect = (index: number, colorId: number) => {
    const row = form.color[index];
    if (row) row.color_id = colorId;
    if (form.color.length === 1) form.main_color = colorId;
};

const colorUploadRefs = ref<Record<number, InstanceType<typeof ImageUploadSingle>>>({});

function setColorUploadRef(idx: number, el: InstanceType<typeof ImageUploadSingle> | null) {
    if (el) colorUploadRefs.value[idx] = el;
}

const productColorItems = colorOptions;

function productColorValue(row: { color_id: number }) {
    return colorOptions.value.find((o: any) => Number(o.value) === Number(row.color_id)) ?? undefined;
}

const loadInitialData = async (id: number) => {
    await fetchCategories();
    await fetchLabels();
    const item = await getById(id);
    console.log("[loadInitialData]", item);

    if (item) {
        loadFormData(item);
        nextTick(() => {
            syncCategoryRowsFromCategoryId();
            syncLabelRowsFromLabel();
        });
    }
};

const handleSubmit = async (event?: Event) => {
    if (event) event.preventDefault();
    if (isSubmitting.value) return;
    isSubmitting.value = true;
    try {
        for (let i = 0; i < form.color.length; i++) {
            await colorUploadRefs.value[i]?.upload?.();
        }
        syncCategoryIdFromRows();
        syncLabelFromRows();
        let success = false;
        if (props.mode === "edit" && props.initialData?.id) {
            success = await updateProduct(Number(props.initialData.id), {
                onSuccess: () => {
                    emit("submit", form);
                    router.push("/products");
                }
            });
        } else {
            success = await addProduct({
                onSuccess: () => {
                    emit("submit", form);
                    router.push("/products");
                }
            });
        }
    } finally {
        isSubmitting.value = false;
    }
};

watch(
    () => props.initialData,
    (data) => {
        if (data?.id) {
            loadInitialData(Number(data.id));
        } else {
            resetForm();
            categoryRows.value = [
                { level1_id: null, level2_id: null, level3_id: null }
            ];
            labelRows.value = [null];
        }
    },
    { immediate: true, deep: true }
);

onMounted(() => {
    fetchCategories();
    fetchProductsColor();
    fetchLabels();
    console.log(form);
});

/** 供父層按鈕使用：一按送出就為 true（含圖片上傳中），直到成功或失敗；用 computed 讓父層能響應式更新 */
const exposedLoading = computed(() => formLoading.value || isSubmitting.value);
defineExpose({
    loading: exposedLoading,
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
                        <h3 class="text-lg font-semibold">
                            {{ mode === "edit" ? "編輯商品" : "新增商品" }}
                        </h3>
                    </template>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <UFormField label="年份" name="year">
                            <USelectMenu
                                :model-value="
                                    yearOptions.find(
                                        (o) =>
                                            Number(o.value) ===
                                            Number(form.year)
                                    )
                                "
                                :items="yearOptions"
                                value-attribute="value"
                                option-attribute="label"
                                class="w-full"
                                @update:model-value="(v: any) => (form.year = v?.value ?? v ?? null)" />
                        </UFormField>
                        <UFormField
                            label="款號"
                            name="style_num"
                            :error="errors.style_num"
                            required>
                            <UInput
                                v-model="form.style_num"
                                placeholder="請輸入款號"
                                size="lg"
                                :disabled="formLoading"
                                class="w-full"
                                @input="clearError('style_num')" />
                        </UFormField>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <UFormField
                            label="中文名稱"
                            name="name_tw"
                            :error="errors.name_tw"
                            required>
                            <UInput
                                v-model="form.name_tw"
                                placeholder="請輸入中文名稱"
                                size="lg"
                                :disabled="formLoading"
                                class="w-full"
                                @input="clearError('name_tw')" />
                        </UFormField>
                        <UFormField
                            label="英文名稱"
                            name="name_en"
                            :error="errors.name_en"
                            required>
                            <UInput
                                v-model="form.name_en"
                                placeholder="請輸入英文名稱"
                                size="lg"
                                :disabled="formLoading"
                                class="w-full"
                                @input="clearError('name_en')" />
                        </UFormField>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <UFormField label="價格" name="price">
                            <UInput
                                v-model="form.price"
                                placeholder="例：980"
                                size="lg"
                                :disabled="formLoading"
                                class="w-full" />
                        </UFormField>
                        <UFormField label="尺寸" name="size">
                            <UInput
                                v-model="form.size"
                                placeholder="例：M / L / XL"
                                size="lg"
                                :disabled="formLoading"
                                class="w-full" />
                        </UFormField>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <UFormField label="版型" name="version">
                            <UInput
                                v-model="form.version"
                                placeholder="例：緊身、亞規合身"
                                size="lg"
                                :disabled="formLoading"
                                class="w-full" />
                        </UFormField>
                    </div>

                    <UFormField label="分類" name="category_id">
                        <div class="space-y-3">
                            <div
                                v-for="(row, idx) in categoryRows"
                                :key="idx"
                                class="flex flex-wrap items-center gap-2 rounded-lg border border-gray-200 p-3">
                                <USelectMenu
                                    :model-value="level1Options.find((o: any) => o.value === row.level1_id)"
                                    :items="level1Options"
                                    value-attribute="value"
                                    option-attribute="label"
                                    placeholder="第一層"
                                    class="min-w-32"
                                    :disabled="formLoading"
                                    @update:model-value="(v: any) => onCategoryLevel1Change(idx, v?.value ?? v ?? null)" />
                                <USelectMenu
                                    :model-value="getLevel2Options(row).find((o: any) => o.value === row.level2_id)"
                                    :items="getLevel2Options(row)"
                                    value-attribute="value"
                                    option-attribute="label"
                                    placeholder="第二層"
                                    class="min-w-32"
                                    :disabled="formLoading"
                                    @update:model-value="(v: any) => onCategoryLevel2Change(idx, v?.value ?? v ?? null)" />
                                <USelectMenu
                                    :model-value="getLevel3Options(row).find((o: any) => o.value === row.level3_id)"
                                    :items="getLevel3Options(row)"
                                    value-attribute="value"
                                    option-attribute="label"
                                    placeholder="第三層"
                                    class="min-w-32"
                                    :disabled="formLoading"
                                    @update:model-value="(v: any) => onCategoryLevel3Change(idx, v?.value ?? v ?? null)" />
                                <UButton
                                    type="button"
                                    size="sm"
                                    color="error"
                                    variant="ghost"
                                    icon="i-lucide-trash-2"
                                    :disabled="categoryRows.length <= 1"
                                    @click="removeCategoryRow(idx)" />
                            </div>
                            <UButton
                                type="button"
                                icon="i-lucide-plus"
                                label="加入多個分類"
                                variant="outline"
                                :disabled="formLoading"
                                @click="addCategoryRow"
                                :ui="{ base: 'w-full justify-center' }" />
                        </div>
                    </UFormField>

                    <UFormField label="商品標示" name="label">
                        <div class="flex flex-wrap gap-3">
                            <div
                                v-for="(labelId, idx) in labelRows"
                                :key="idx"
                                class="flex flex-wrap items-center gap-2 rounded-lg border border-gray-200 p-3">
                                <USelectMenu
                                    :model-value="labelOptions.find((o: any) => Number(o.value) === Number(labelId))"
                                    :items="labelOptions"
                                    value-attribute="value"
                                    option-attribute="label"
                                    placeholder="請選擇標示"
                                    class="min-w-40"
                                    :disabled="formLoading"
                                    @update:model-value="(v: any) => onLabelChange(idx, v?.value ?? v ?? null)" />
                                <UButton
                                    type="button"
                                    size="sm"
                                    color="error"
                                    variant="ghost"
                                    icon="i-lucide-trash-2"
                                    :disabled="labelRows.length <= 1"
                                    @click="removeLabelRow(idx)" />
                            </div>
                            <UButton
                                type="button"
                                icon="i-lucide-plus"
                                label="加入多個標示"
                                variant="outline"
                                :disabled="formLoading"
                                @click="addLabelRow"
                                :ui="{ base: 'w-full justify-center' }" />
                        </div>
                    </UFormField>

                    <!-- 顏色與圖片 -->
                    <UFormField label="顏色與圖片">
                        <div class="flex flex-wrap gap-3">
                            <div
                                v-for="(row, idx) in form.color"
                                :key="idx"
                                class="relative flex flex-col gap-3 rounded-lg border border-gray-200 p-3">
                                <div class="flex items-center gap-2">
                                    <input
                                        v-model="form.main_color"
                                        type="radio"
                                        :value="row.color_id"
                                        name="main_color"
                                        class="rounded-full" />
                                    <span class="text-sm">主要</span>
                                </div>
                                <USelectMenu
                                    :model-value="productColorValue(row)"
                                    :items="productColorItems"
                                    value-attribute="value"
                                    option-attribute="label"
                                    class="w-48"
                                    @update:model-value="(v: any) => onColorSelect(idx, typeof v === 'object' && v != null && 'value' in v ? v.value : v)" />
                                <div class="min-w-[140px]">
                                    <ImageUploadSingle
                                        :ref="(el: any) => setColorUploadRef(idx, el)"
                                        v-model="row.color_pic"
                                        label=""
                                        :name="`color_pic_${idx}`"
                                        upload-endpoint="/upload/products"
                                        :preview-base-url="`${apiBase}/uploads/products/`"
                                        preview-max-width="200px" />
                                </div>
                                <UButton
                                    type="button"
                                    size="sm"
                                    color="error"
                                    variant="ghost"
                                    icon="i-lucide-trash-2"
                                    class="absolute top-2 right-2"
                                    @click="removeColorRow(idx)" />
                            </div>
                            <UButton
                                type="button"
                                icon="i-lucide-plus"
                                label="加入顏色"
                                variant="outline"
                                :disabled="formLoading"
                                @click="addColorRow"
                                :ui="{ base: 'w-full justify-center' }" />
                        </div>
                    </UFormField>

                    <UFormField label="商品特色" name="description">
                        <UTextarea
                            v-model="form.description"
                            placeholder="請輸入商品特色"
                            :disabled="formLoading"
                            :rows="4"
                            class="w-full" />
                    </UFormField>

                    <UFormField label="材質" name="ingredient">
                        <UInput
                            v-model="form.ingredient"
                            placeholder="例：88% 聚酯纖維 / 12% 彈性纖維"
                            :disabled="formLoading"
                            class="w-full" />
                    </UFormField>

                    <UFormField label="洗滌" name="washing">
                        <UInput
                            v-model="form.washing"
                            placeholder="例：可水洗 / 參閱產品洗標"
                            :disabled="formLoading"
                            class="w-full" />
                    </UFormField>

                    <UFormField label="其他" name="other">
                        <UTextarea
                            v-model="form.other"
                            placeholder="其他說明"
                            :disabled="formLoading"
                            :rows="2"
                            class="w-full" />
                    </UFormField>

                    <UFormField label="商品說明" name="content">
                        <UTextarea
                            v-model="form.content"
                            placeholder="請輸入商品介紹內文"
                            :disabled="formLoading"
                            :rows="6"
                            class="w-full" />
                    </UFormField>

                    <UFormField label="排序" name="sort">
                        <UInput
                            v-model.number="form.sort"
                            type="number"
                            :disabled="formLoading"
                            class="w-24" />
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
                        label="取消"
                        :to="'/products'" />
                    <UButton
                        type="button"
                        color="success"
                        icon="i-lucide-save"
                        :loading="formLoading || isSubmitting"
                        :disabled="formLoading || isSubmitting"
                        @click="handleSubmit()"
                        :label="mode === 'edit' ? '儲存' : '新增商品'" />
                </div>
            </section>
        </UForm>
    </template>
</template>
