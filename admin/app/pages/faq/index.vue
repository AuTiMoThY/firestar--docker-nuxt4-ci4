<script lang="ts" setup>
import { useSortable } from "@vueuse/integrations/useSortable";
import DeleteConfirmModal from "~/components/DeleteConfirmModal.vue";

definePageMeta({
    middleware: ["auth", "permission"]
});

const title = "常見問題";
useSeoMeta({ title });

const { hasPermission, isSuperAdmin } = usePermission();
const canEdit = computed(() => isSuperAdmin() || hasPermission("faq.edit"));

const UPLOAD_PAGES = "/upload/pages";

const { form, pageLoading, pageSubmitError, fetchPageData, savePage } =
    useAppFaq();

const {
    categories,
    loading: categoriesLoading,
    fetchCategories,
    add: addCategory,
    update: updateCategory,
    remove: removeCategory,
    updateSortOrder: updateCategorySortOrder
} = useAppFaqCategory();

const {
    items,
    loading: itemsLoading,
    fetchItems,
    add: addItem,
    update: updateItem,
    remove: removeItem
} = useAppFaqItem();

const isSubmitting = ref(false);
const categoryOptions = ref<{ id: number; name: string; sort_order: number }[]>([]);
const activeCategoryId = ref<number>(0);
const activeCategoryLabel = computed(() => {
    const c = categoryOptions.value.find((o) => o.id === activeCategoryId.value);
    return c?.name ?? "請選擇分類";
});

const categorySelectOptions = computed(() =>
    categoryOptions.value.map((c) => ({ value: c.id, label: c.name }))
);

const handleTabChange = (id: number) => {
    activeCategoryId.value = id;
    loadList();
};

const loadCategories = async () => {
    await fetchCategories();
    categoryOptions.value = [...categories.value];
    const first = categoryOptions.value[0];
    if (first && activeCategoryId.value === 0) {
        activeCategoryId.value = first.id;
        await loadList();
    } else if (activeCategoryId.value > 0) {
        await loadList();
    }
};

const loadList = async () => {
    if (activeCategoryId.value < 1) return;
    await fetchItems(activeCategoryId.value);
};

// 分類 Modal（含 useSortable 拖曳排序）
const categoryModalOpen = ref(false);
const categoryFormName = ref("");
const categoryFormSort = ref(0);
const categoryEditId = ref<number | null>(null);
const categorySaveDisabled = ref(false);
const sortableCategoryList = ref<{ id: number; name: string; sort_order: number }[]>([]);
const categoryListRef = ref<HTMLElement | null>(null);
const categorySortDirty = ref(false);
let categorySortableStop: (() => void) | null = null;

watch(categoryModalOpen, async (isOpen) => {
    if (!isOpen) {
        categorySortableStop?.();
        categorySortableStop = null;
        categorySortDirty.value = false;
        return;
    }
    categorySortDirty.value = false;
    sortableCategoryList.value = [...categoryOptions.value];
    await nextTick();
    if (!categoryListRef.value) return;
    const sortable = useSortable(
        categoryListRef as Ref<HTMLElement>,
        sortableCategoryList,
        {
            handle: ".drag-handle",
            animation: 150,
            onUpdate: () => {
                categorySortDirty.value = true;
            }
        } as Parameters<typeof useSortable>[2]
    );
    categorySortableStop = sortable.stop;
});

async function saveCategorySortOrder() {
    const list = sortableCategoryList.value.map((c, i) => ({
        id: c.id,
        sort_order: i
    }));
    const ok = await updateCategorySortOrder(list);
    if (ok) {
        categorySortDirty.value = false;
        await loadCategories();
        sortableCategoryList.value = [...categoryOptions.value];
    }
}

function openCategoryModal() {
    categoryEditId.value = null;
    categoryFormName.value = "";
    categoryFormSort.value = categoryOptions.value.length;
    categoryModalOpen.value = true;
}

function openCategoryEdit(cat: { id: number; name: string; sort_order: number }) {
    categoryEditId.value = cat.id;
    categoryFormName.value = cat.name;
    categoryFormSort.value = cat.sort_order;
    categoryModalOpen.value = true;
}

async function saveCategory() {
    const name = categoryFormName.value.trim();
    if (!name) return;
    categorySaveDisabled.value = true;
    try {
        if (categoryEditId.value != null && categoryEditId.value > 0) {
            const ok = await updateCategory(categoryEditId.value, {
                name,
                sort_order: categoryFormSort.value
            });
            if (ok) {
                categoryModalOpen.value = false;
                await loadCategories();
            }
        } else {
            const id = await addCategory(name, categoryFormSort.value);
            if (id != null) {
                categoryModalOpen.value = false;
                await loadCategories();
            }
        }
    } finally {
        categorySaveDisabled.value = false;
    }
}

async function removeCategoryById(id: number) {
    const ok = await removeCategory(id);
    if (ok) {
        await loadCategories();
        sortableCategoryList.value = [...categoryOptions.value];
        if (activeCategoryId.value === id) {
            const first = categoryOptions.value[0];
            activeCategoryId.value = first ? first.id : 0;
            if (activeCategoryId.value > 0) await loadList();
        }
    }
}

const itemAddOpen = ref(false);
const itemAddSubmitting = ref(false);
const itemEditSubmitting = ref(false);
const itemAddForm = ref({
    category_id: 0,
    title: "",
    content: "",
    sort_order: 0
});
const itemEditOpen = ref(false);
const itemEditId = ref(0);
const itemEditForm = ref({
    category_id: 0,
    title: "",
    content: "",
    sort_order: 0
});

const deleteTarget = ref<"category" | "item" | null>(null);
const deleteId = ref(0);
const deleteCategoryId = ref<number | undefined>();
const deleteConfirmOpen = ref(false);
const deleteDisabled = ref(false);
const showHtmlCodePage = ref(false);

const emptyHtml = '<span class="text-gray-400">（未填）</span>';

onMounted(async () => {
    await fetchPageData();
    await loadCategories();
});

const handleSavePage = async () => {
    isSubmitting.value = true;
    try {
        await savePage();
    } finally {
        isSubmitting.value = false;
    }
};

const openItemAdd = () => {
    if (!activeCategoryId.value) return;
    itemAddForm.value = {
        category_id: activeCategoryId.value,
        title: "",
        content: "",
        sort_order: items.value.length
    };
    itemAddOpen.value = true;
};

const submitItemAdd = async () => {
    if (!itemAddForm.value.category_id) return;
    itemAddSubmitting.value = true;
    try {
        const id = await addItem({
            category_id: itemAddForm.value.category_id,
            title: itemAddForm.value.title,
            content: itemAddForm.value.content,
            sort_order: itemAddForm.value.sort_order
        });
        if (id) itemAddOpen.value = false;
    } finally {
        itemAddSubmitting.value = false;
    }
};

const openItemEdit = (itemRow: any) => {
    itemEditId.value = itemRow.id;
    itemEditForm.value = {
        category_id: itemRow.category_id,
        title: itemRow.title ?? "",
        content: itemRow.content ?? "",
        sort_order: itemRow.sort_order ?? 0
    };
    itemEditOpen.value = true;
};

const submitItemEdit = async () => {
    itemEditSubmitting.value = true;
    const ok = await updateItem(itemEditId.value, {
        category_id: itemEditForm.value.category_id,
        title: itemEditForm.value.title,
        content: itemEditForm.value.content,
        sort_order: itemEditForm.value.sort_order
    });
    if (ok) {
        itemEditOpen.value = false;
        itemEditSubmitting.value = false;
    }
};

const openItemDelete = (itemRow: any) => {
    deleteTarget.value = "item";
    deleteId.value = itemRow.id;
    deleteCategoryId.value = itemRow.category_id;
    deleteConfirmOpen.value = true;
};

const confirmDelete = async () => {
    deleteDisabled.value = true;
    try {
        if (deleteTarget.value === "item") {
            await removeItem(deleteId.value, deleteCategoryId.value);
            await loadList();
        }
        deleteConfirmOpen.value = false;
        deleteTarget.value = null;
    } finally {
        deleteDisabled.value = false;
    }
};
</script>

<template>
    <PageMain>
        <template #header>
            <UDashboardNavbar
                :title="title"
                :ui="{ right: 'gap-3', title: 'text-primary' }">
                <template #leading>
                    <UDashboardSidebarCollapse />
                </template>
                <template #trailing> </template>
            </UDashboardNavbar>
            <UDashboardToolbar>
                <div class="flex flex-col w-full py-4 space-y-4">
                    <div class="flex items-center justify-between">
                        <h3 class="text-lg font-semibold">選擇分類</h3>
                        <UButton
                            v-if="canEdit"
                            label="編輯分類"
                            color="primary"
                            icon="i-lucide-settings"
                            @click="openCategoryModal" />
                    </div>
                    <div
                        v-if="categoryOptions.length === 0"
                        class="py-4 text-default-500">
                        尚無分類，請點「編輯分類」新增
                    </div>
                    <div v-else class="flex flex-wrap gap-2">
                        <UButton
                            v-for="opt in categoryOptions"
                            :key="opt.id"
                            :label="opt.name"
                            :color="
                                activeCategoryId === opt.id
                                    ? 'primary'
                                    : 'neutral'
                            "
                            :variant="
                                activeCategoryId === opt.id
                                    ? 'solid'
                                    : 'outline'
                            "
                            @click="handleTabChange(opt.id)" />
                    </div>
                </div>
            </UDashboardToolbar>
        </template>
        <template #body>
            <div class="space-y-6">
                <!-- 頁面說明 -->
                <UCard :ui="{ body: 'space-y-4', header: 'flex items-center justify-between' }">
                    <template #header>
                        <h3 class="text-lg font-semibold">頁面說明</h3>
                        <UButton
                            v-if="canEdit"
                            label="儲存頁面說明"
                            color="primary"
                            icon="i-lucide-save"
                            :loading="pageLoading || isSubmitting"
                            :disabled="pageLoading || isSubmitting"
                            @click="handleSavePage" />
                    </template>
                    <PageLoading v-if="pageLoading" />
                    <template v-else>
                        <UFormField
                            label="說明區塊內容（顯示於常見問題頁上方）"
                            name="content">
                            <div class="space-y-2">
                                <div v-if="canEdit" class="flex justify-end">
                                    <UButton
                                        :icon="
                                            showHtmlCodePage
                                                ? 'i-lucide-code'
                                                : 'i-lucide-eye'
                                        "
                                        :label="
                                            showHtmlCodePage
                                                ? '顯示編輯器'
                                                : '顯示 HTML 原始碼'
                                        "
                                        color="neutral"
                                        variant="outline"
                                        size="sm"
                                        @click="
                                            showHtmlCodePage = !showHtmlCodePage
                                        " />
                                </div>
                                <div v-if="!showHtmlCodePage">
                                    <TiptapEditor
                                        v-model="form.content"
                                        :upload-endpoint="UPLOAD_PAGES" />
                                </div>
                                <div v-else class="relative">
                                    <CodeEditor
                                        v-model="form.content"
                                        :disabled="pageLoading" />
                                </div>
                            </div>
                        </UFormField>
                        <div
                            v-if="pageSubmitError"
                            class="text-sm text-red-500">
                            {{ pageSubmitError }}
                        </div>
                        <div v-if="canEdit" class="flex justify-end">
                            <UButton
                                label="儲存"
                                color="primary"
                                icon="i-lucide-save"
                                :loading="isSubmitting"
                                :disabled="isSubmitting"
                                @click="handleSavePage" />
                        </div>
                    </template>
                </UCard>

                <!-- 問題清單 -->
                <UCard :ui="{ body: 'space-y-4' }">
                    <template #header>
                        <div
                            class="flex items-center justify-between flex-wrap gap-2">
                            <h3 class="text-lg font-semibold">問題清單</h3>
                            <UButton
                                v-if="canEdit"
                                label="新增問題"
                                color="primary"
                                size="sm"
                                icon="i-lucide-plus"
                                :disabled="activeCategoryId < 1"
                                @click="openItemAdd" />
                        </div>
                    </template>
                    <div v-if="activeCategoryId < 1" class="text-gray-500 py-4">
                        請先選擇或新增問題分類。
                    </div>
                    <div
                        v-else-if="itemsLoading"
                        class="flex justify-center py-4">
                        <UIcon
                            name="i-lucide-loader-2"
                            class="w-6 h-6 animate-spin" />
                    </div>
                    <div v-else class="space-y-4">
                        <div
                            v-for="(item, idx) in items"
                            :key="item.id"
                            class="border border-gray-200 rounded-lg p-4 space-y-2">
                            <div class="flex items-start justify-between gap-2">
                                <div class="flex-1 min-w-0">
                                    <div class="flex items-center gap-2 font-medium text-gray-700">
                                        Q{{ idx + 1 }}.
                                        <div
                                        class="prose prose-sm max-w-none mt-1"
                                        v-html="item.title || emptyHtml" />
                                    </div>
                                    <div
                                        class="prose prose-sm max-w-none mt-1 line-clamp-1"
                                        v-html="item.content || emptyHtml" />
                                </div>
                                <div v-if="canEdit" class="flex gap-2 shrink-0">
                                    <UButton
                                        size="xs"
                                        color="neutral"
                                        variant="ghost"
                                        icon="i-lucide-pencil"
                                        @click="openItemEdit(item)" />
                                    <UButton
                                        size="xs"
                                        color="error"
                                        variant="ghost"
                                        icon="i-lucide-trash-2"
                                        @click="openItemDelete(item)" />
                                </div>
                            </div>
                        </div>
                        <p
                            v-if="items.length === 0"
                            class="text-gray-500">
                            此分類尚無問題，請點「新增問題」。
                        </p>
                    </div>
                </UCard>
            </div>

            <!-- 編輯分類 Modal -->
            <UModal
                v-model:open="categoryModalOpen"
                :title="categoryEditId ? '編輯分類' : '新增分類'">
                <template #body>
                    <div class="space-y-4">
                        <UFormField label="分類名稱">
                            <UInput
                                v-model="categoryFormName"
                                placeholder="請輸入分類名稱"
                                class="w-full" />
                        </UFormField>
                        <UFormField label="排序（數字越小越前）">
                            <UInput
                                v-model="categoryFormSort"
                                type="number"
                                class="w-full" />
                        </UFormField>
                        <div class="flex justify-end gap-2">
                            <UButton
                                label="取消"
                                variant="outline"
                                @click="categoryModalOpen = false" />
                            <UButton
                                label="儲存"
                                color="primary"
                                :disabled="
                                    categorySaveDisabled ||
                                    !categoryFormName.trim()
                                "
                                @click="saveCategory" />
                        </div>
                        <div
                            v-if="sortableCategoryList.length > 0"
                            class="border-t border-default-200 pt-4">
                            <div class="mb-2 flex items-center justify-between">
                                <p class="text-sm font-medium text-default-600">
                                    現有分類（拖曳可調整排序）
                                </p>
                                <UButton
                                    v-if="categorySortDirty"
                                    label="更新排序"
                                    color="success"
                                    size="xs"
                                    icon="i-lucide-save"
                                    @click="saveCategorySortOrder" />
                            </div>
                            <ul ref="categoryListRef" class="space-y-2">
                                <li
                                    v-for="cat in sortableCategoryList"
                                    :key="cat.id"
                                    class="flex items-center gap-2 rounded-lg border border-default-200 bg-default-50 px-3 py-2">
                                    <span
                                        class="drag-handle cursor-grab touch-none text-default-400 hover:text-default-600 active:cursor-grabbing"
                                        aria-label="拖曳以調整順序">
                                        <UIcon
                                            name="i-lucide-grip-vertical"
                                            class="h-4 w-4" />
                                    </span>
                                    <span class="flex-1">{{ cat.name }}</span>
                                    <div class="flex gap-2">
                                        <UButton
                                            icon="i-lucide-pencil"
                                            color="neutral"
                                            variant="ghost"
                                            size="xs"
                                            @click="openCategoryEdit(cat)" />
                                        <UButton
                                            icon="i-lucide-trash-2"
                                            color="error"
                                            variant="ghost"
                                            size="xs"
                                            @click="removeCategoryById(cat.id)" />
                                    </div>
                                </li>
                            </ul>
                        </div>
                    </div>
                </template>
            </UModal>

            <!-- 新增問題 Modal -->
            <UModal
                v-model:open="itemAddOpen"
                title="新增問題"
                class="max-w-3xl">
                <template #body>
                    <div class="space-y-4">
                        <UFormField label="分類">
                            <USelectMenu
                                :model-value="categorySelectOptions.find((o: any) => o.value === itemAddForm.category_id) || undefined"
                                :items="categorySelectOptions"
                                value-attribute="value"
                                option-attribute="label"
                                class="w-full"
                                @update:model-value="(opt: any) => { itemAddForm.category_id = opt?.value ?? 0 }" />
                        </UFormField>
                        <UFormField label="問題標題（可設文字顏色）">
                            <TiptapEditorSimple v-model="itemAddForm.title" />
                        </UFormField>
                        <UFormField label="問題內容">
                            <TiptapEditor
                                v-model="itemAddForm.content"
                                :upload-endpoint="UPLOAD_PAGES" />
                        </UFormField>
                    </div>
                    <div class="flex justify-end gap-2 mt-4">
                        <UButton
                            color="neutral"
                            variant="outline"
                            @click="itemAddOpen = false"
                            >取消</UButton
                        >
                        <UButton
                            color="primary"
                            :loading="itemAddSubmitting"
                            :disabled="itemAddSubmitting"
                            @click="submitItemAdd"
                            >新增</UButton
                        >
                    </div>
                </template>
            </UModal>

            <!-- 編輯問題 Modal -->
            <UModal
                v-model:open="itemEditOpen"
                title="編輯問題"
                class="max-w-3xl">
                <template #body>
                    <div class="space-y-4">
                        <UFormField label="分類">
                            <USelectMenu
                                :model-value="categorySelectOptions.find((o: any) => o.value === itemEditForm.category_id) || undefined"
                                :items="categorySelectOptions"
                                value-attribute="value"
                                option-attribute="label"
                                class="w-full"
                                @update:model-value="(opt: any) => { itemEditForm.category_id = opt?.value ?? 0 }" />
                        </UFormField>
                        <UFormField label="問題標題（可設文字顏色）">
                            <TiptapEditorSimple v-model="itemEditForm.title" />
                        </UFormField>
                        <UFormField label="問題內容">
                            <TiptapEditor
                                v-model="itemEditForm.content"
                                :upload-endpoint="UPLOAD_PAGES" />
                        </UFormField>
                    </div>
                    <div class="flex justify-end gap-2 mt-4">
                        <UButton
                            color="neutral"
                            variant="outline"
                            @click="itemEditOpen = false"
                            >取消</UButton
                        >
                        <UButton color="primary" @click="submitItemEdit"
                            >儲存</UButton
                        >
                    </div>
                </template>
            </UModal>

            <DeleteConfirmModal
                v-model:open="deleteConfirmOpen"
                :title="deleteTarget === 'category' ? '刪除分類' : '刪除問題'"
                :description="
                    deleteTarget === 'category'
                        ? '刪除後該分類下所有問題也會一併刪除。'
                        : '確定要刪除此問題？'
                "
                :is-disabled="deleteDisabled"
                :on-confirm="confirmDelete" />
        </template>
    </PageMain>
</template>
