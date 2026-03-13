<script setup lang="ts">
import { useSortable } from "@vueuse/integrations/useSortable";
import type {
    BicycleCategoryItem,
    BicycleItem
} from "~/composables/useAppBicycle";
import ImageUploadSingle from "~/components/Form/ImageUploadSingle.vue";
import DeleteConfirmModal from "~/components/DeleteConfirmModal.vue";

definePageMeta({
    middleware: ["auth", "permission"]
});

const title = "自行車系列管理";
useSeoMeta({
    title
});

const { hasPermission, isSuperAdmin } = usePermission();
const canEdit = computed(() => isSuperAdmin() || hasPermission("bicycle.edit"));
const { public: runtimePublic } = useRuntimeConfig();
const apiBase = (runtimePublic.apiBase as string).replace(/\/$/, "");

const {
    loading,
    updateLoading,
    fetchCategories,
    fetchList,
    addBicycle,
    updateBicycle,
    deleteBicycle,
    addCategory,
    updateCategory,
    deleteCategory,
    updateCategorySortOrder,
    updateBicycleSortOrder
} = useAppBicycle();

const categoryOptions = ref<BicycleCategoryItem[]>([]);
const activeCategoryId = ref<number>(0);
const list = ref<BicycleItem[]>([]);

const activeCategoryLabel = computed(() => {
    const c = categoryOptions.value.find(
        (o) => o.id === activeCategoryId.value
    );
    return c?.name ?? "請選擇分類";
});

const handleTabChange = (id: number) => {
    activeCategoryId.value = id;
    loadList();
};

const loadCategories = async () => {
    categoryOptions.value = await fetchCategories();
    const first = categoryOptions.value[0];
    if (first && activeCategoryId.value === 0) {
        activeCategoryId.value = first.id;
        await loadList();
    } else if (activeCategoryId.value > 0) {
        await loadList();
    }
};

const loadList = async () => {
    if (activeCategoryId.value < 1) {
        list.value = [];
        listSortableStop?.();
        listSortableStop = null;
        return;
    }
    list.value = await fetchList(activeCategoryId.value);
    listSortDirty.value = false;
    await nextTick();
    if (list.value.length > 0) {
        setupListSortable();
    } else {
        listSortableStop?.();
        listSortableStop = null;
    }
};

// 列表 useSortable（拖曳排序）
const listBodyRef = ref<HTMLElement | null>(null);
const listSortDirty = ref(false);
let listSortableStop: (() => void) | null = null;

function setupListSortable() {
    if (!listBodyRef.value) return;
    listSortableStop?.();
    const sortable = useSortable(listBodyRef, list, {
        handle: ".list-drag-handle",
        animation: 150,
        draggable: "tr",
        fallbackOnBody: true,
        swapThreshold: 0.65,
        onUpdate: async () => {
            const currentList = list.value || [];
            const rows = (Array.from(
                listBodyRef.value?.querySelectorAll("tr[data-bicycle-id]") ?? []
            ) || []) as HTMLElement[];
            const idsAfterDom = rows
                .map((r) => r.dataset.bicycleId)
                .filter(Boolean);
            const map = new Map(
                currentList
                    .filter((x) => x && x.id != null)
                    .map((x) => [String(x.id), x])
            );
            const newList = idsAfterDom
                .map((id) => map.get(String(id)))
                .filter(Boolean) as BicycleItem[];
            if (newList.length === 0 || newList.length !== map.size) {
                await loadList();
                await nextTick();
                setupListSortable();
                return;
            }
            list.value = [...newList];
            listSortDirty.value = true;
            await nextTick();
            setupListSortable();
        }
    });
    listSortableStop = sortable.stop;
}

async function saveListSortOrder() {
    const orderList = list.value.map((item, i) => ({ id: item.id, sort: i }));
    const ok = await updateBicycleSortOrder(orderList);
    if (ok) {
        listSortDirty.value = false;
        await loadList();
    }
}

// 分類 Modal（含 useSortable 拖曳排序）
const categoryModalOpen = ref(false);
const categoryFormName = ref("");
const categoryCustomLink = ref("");
const categoryFormSort = ref(0);
const categoryEditId = ref<number | null>(null);
const categorySaveDisabled = ref(false);
const sortableCategoryList = ref<BicycleCategoryItem[]>([]);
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
    const sortable = useSortable(categoryListRef, sortableCategoryList, {
        handle: ".drag-handle",
        animation: 150,
        onUpdate: () => {
            categorySortDirty.value = true;
        }
    });
    categorySortableStop = sortable.stop;
});

async function saveCategorySortOrder() {
    const list = sortableCategoryList.value.map((c, i) => ({
        id: c.id,
        sort: i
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
    categoryCustomLink.value = "";
    categoryFormSort.value = categoryOptions.value.length;
    categoryModalOpen.value = true;
}

function openCategoryEdit(cat: BicycleCategoryItem) {
    categoryEditId.value = cat.id;
    categoryFormName.value = cat.name;
    categoryCustomLink.value = cat.custom_link;
    categoryFormSort.value = cat.sort;
    categoryModalOpen.value = true;
}

async function saveCategory() {
    const name = categoryFormName.value.trim();
    const custom_link = categoryCustomLink.value.trim();
    if (!name) return;
    categorySaveDisabled.value = true;
    try {
        if (categoryEditId.value != null && categoryEditId.value > 0) {
            const ok = await updateCategory(categoryEditId.value, {
                name,
                custom_link,
                sort: categoryFormSort.value
            });
            if (ok) {
                categoryModalOpen.value = false;
                await loadCategories();
            }
        } else {
            const ok = await addCategory(
                name,
                custom_link,
                categoryFormSort.value
            );
            if (ok) {
                categoryModalOpen.value = false;
                await loadCategories();
            }
        }
    } finally {
        categorySaveDisabled.value = false;
    }
}

async function removeCategory(id: number) {
    const ok = await deleteCategory(id);
    if (ok) {
        await loadCategories();
        sortableCategoryList.value = [...categoryOptions.value];
        if (activeCategoryId.value === id) {
            const first = categoryOptions.value[0];
            activeCategoryId.value = first ? first.id : 0;
            list.value = [];
        }
    }
}

// 新增自行車 Modal
const addModalOpen = ref(false);
const addForm = ref({ cover: "", image: "", sort: 0 });
const addCoverRef = ref<InstanceType<typeof ImageUploadSingle> | null>(null);
const addImageRef = ref<InstanceType<typeof ImageUploadSingle> | null>(null);
const addSaveDisabled = ref(false);

function addBicycleModal() {
    if (activeCategoryId.value < 1) {
        const toast = useToast();
        toast.add({ title: "請先選擇或新增分類", color: "warning" });
        return;
    }
    addForm.value = { cover: "", image: "", sort: list.value.length };
    addCoverRef.value?.reset?.();
    addImageRef.value?.reset?.();
    addModalOpen.value = true;
}

async function saveAddBicycle() {
    if (activeCategoryId.value < 1) return;
    addSaveDisabled.value = true;
    try {
        const coverUpload = await addCoverRef.value?.upload?.();
        const imageUpload = await addImageRef.value?.upload?.();
        if (coverUpload === false || imageUpload === false) {
            return;
        }
        await nextTick();
        const cover = addForm.value.cover;
        const image = addForm.value.image;
        const ok = await addBicycle({
            category_id: activeCategoryId.value,
            cover: cover || undefined,
            image: image || undefined,
            sort: addForm.value.sort
        });
        if (ok) {
            addModalOpen.value = false;
            await loadList();
        }
    } finally {
        addSaveDisabled.value = false;
    }
}

// 編輯自行車 Modal
const editModalOpen = ref(false);
const editItem = ref<BicycleItem | null>(null);
const editForm = ref({ cover: "", image: "", sort: 0 });
const editCoverRef = ref<InstanceType<typeof ImageUploadSingle> | null>(null);
const editImageRef = ref<InstanceType<typeof ImageUploadSingle> | null>(null);
const editSaveDisabled = ref(false);

function openEditModal(item: BicycleItem) {
    editItem.value = item;
    editForm.value = {
        cover: item.cover ?? "",
        image: item.image ?? "",
        sort: item.sort
    };
    nextTick(() => {
        editCoverRef.value?.loadInitialValue?.(item.cover ?? "");
        editImageRef.value?.loadInitialValue?.(item.image ?? "");
    });
    editModalOpen.value = true;
}

async function saveEditBicycle() {
    const item = editItem.value;
    if (!item) return;
    editSaveDisabled.value = true;
    try {
        const coverUpload = await editCoverRef.value?.upload?.();
        const imageUpload = await editImageRef.value?.upload?.();
        if (coverUpload === false || imageUpload === false) {
            return;
        }
        await nextTick();
        const cover = editForm.value.cover;
        const image = editForm.value.image;
        const ok = await updateBicycle({
            id: item.id,
            cover: cover || undefined,
            image: image || undefined,
            sort: editForm.value.sort
        });
        if (ok) {
            editModalOpen.value = false;
            await loadList();
        }
    } finally {
        editSaveDisabled.value = false;
    }
}

// 刪除確認
const deleteConfirmModalOpen = ref(false);
const deleteTarget = ref<BicycleItem | null>(null);
const deleteIsDisabled = ref(false);

function openDeleteConfirm(item: BicycleItem) {
    deleteTarget.value = item;
    deleteConfirmModalOpen.value = true;
}

async function handleConfirmDelete() {
    if (!deleteTarget.value) return;
    deleteIsDisabled.value = true;
    try {
        const ok = await deleteBicycle(deleteTarget.value.id);
        if (ok) {
            deleteConfirmModalOpen.value = false;
            deleteTarget.value = null;
            await loadList();
        }
    } finally {
        deleteIsDisabled.value = false;
    }
}

onMounted(() => {
    loadCategories();
});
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
                <template #right>
                    <UButton
                        v-if="canEdit && listSortDirty"
                        label="更新排序"
                        color="success"
                        size="sm"
                        icon="i-lucide-save"
                        :loading="updateLoading"
                        @click="saveListSortOrder" />
                    <UButton
                        v-if="canEdit"
                        label="新增"
                        color="primary"
                        icon="i-lucide-plus"
                        :disabled="activeCategoryId < 1"
                        @click="addBicycleModal" />
                </template>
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
                            :label="`${opt.name} ${
                                opt.custom_link ? `(${opt.custom_link})` : ''
                            }`"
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
            <PageLoading v-if="loading" />
            <div
                v-else-if="activeCategoryId < 1"
                class="py-12 text-center text-default-500">
                請先選擇或新增分類
            </div>
            <div
                v-else-if="list.length === 0"
                class="py-12 text-center text-default-500">
                尚無商品，請從上方加入
            </div>
            <div v-else class="overflow-x-auto">
                <table
                    class="w-full text-left text-sm border-separate border-spacing-0 overflow-clip">
                    <thead
                        class="[&>tr]:bg-elevated/50 [&>tr]:after:content-none sticky top-0 inset-x-0 bg-default/75 backdrop-blur z-1">
                        <tr class="">
                            <th
                                v-if="canEdit"
                                class="border-y border-l border-default rounded-l-lg w-10 p-2" />
                            <th class="border-y border-default p-2 text-center">
                                封面
                            </th>
                            <th class="border-y border-default p-2 text-center">
                                排序
                            </th>
                            <th
                                v-if="canEdit"
                                class="border-y border-r border-default rounded-r-lg p-2">
                                操作
                            </th>
                        </tr>
                    </thead>
                    <tbody ref="listBodyRef">
                        <tr
                            v-for="item in list"
                            :key="item.id"
                            :data-bicycle-id="item.id"
                            class="">
                            <td v-if="canEdit" class="p-2 border-b border-default">
                                <span
                                    class="list-drag-handle inline-flex cursor-grab touch-none text-default-400 hover:text-default-600 active:cursor-grabbing"
                                    aria-label="拖曳以調整順序">
                                    <UIcon
                                        name="i-lucide-grip-vertical"
                                        class="h-4 w-4" />
                                </span>
                            </td>
                            <td class="p-2 border-b border-default text-center">
                                <img
                                    v-if="item.cover_url"
                                    :src="item.cover_url"
                                    alt="封面"
                                    class="w-24 aspect-square rounded object-contain inline-block" />
                                <span v-else class="text-default-400">—</span>
                            </td>
                            <td class="p-2 border-b border-default text-center">
                                {{ item.sort }}
                            </td>
                            <td v-if="canEdit" class="p-2 border-b border-default">
                                <div class="flex items-center gap-2">
                                    <UButton
                                        icon="i-lucide-pencil"
                                        label="編輯"
                                        color="primary"
                                        variant="outline"
                                        size="xs"
                                        @click="openEditModal(item)" />
                                    <UButton
                                        icon="i-lucide-trash-2"
                                        label="刪除"
                                        color="error"
                                        variant="outline"
                                        size="xs"
                                        @click="openDeleteConfirm(item)" />
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <!-- 分類編輯 Modal -->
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
                        <UFormField label="自訂連結">
                            <UInput
                                v-model="categoryCustomLink"
                                placeholder="請輸入自訂連結"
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
                                    :loading="updateLoading"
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
                                            @click="removeCategory(cat.id)" />
                                    </div>
                                </li>
                            </ul>
                        </div>
                    </div>
                </template>
            </UModal>

            <!-- 新增自行車 Modal -->
            <UModal v-model:open="addModalOpen" title="新增自行車">
                <template #body>
                    <div class="space-y-4">
                        <ImageUploadSingle
                            ref="addCoverRef"
                            v-model="addForm.cover"
                            label="封面圖"
                            upload-endpoint="/upload/bicycle"
                            :preview-base-url="`${apiBase}/uploads/bicycle/`"
                            preview-max-width="240px"
                            preview-aspect-ratio="1/1" />
                        <ImageUploadSingle
                            ref="addImageRef"
                            v-model="addForm.image"
                            label="內容圖（可選）"
                            upload-endpoint="/upload/bicycle"
                            :preview-base-url="`${apiBase}/uploads/bicycle/`"
                            preview-aspect-ratio="815/580" />
                        <UFormField label="排序">
                            <UInput
                                v-model="addForm.sort"
                                type="number"
                                class="w-full" />
                        </UFormField>
                        <div class="flex justify-end gap-2">
                            <UButton
                                label="取消"
                                variant="outline"
                                @click="addModalOpen = false" />
                            <UButton
                                label="儲存"
                                color="primary"
                                :disabled="addSaveDisabled"
                                @click="saveAddBicycle" />
                        </div>
                    </div>
                </template>
            </UModal>

            <!-- 編輯自行車 Modal -->
            <UModal v-model:open="editModalOpen" title="編輯自行車">
                <template #body>
                    <div class="space-y-4">
                        <ImageUploadSingle
                            ref="editCoverRef"
                            v-model="editForm.cover"
                            label="封面圖"
                            upload-endpoint="/upload/bicycle"
                            :preview-base-url="`${apiBase}/uploads/bicycle/`"
                            preview-aspect-ratio="1/1" />
                        <ImageUploadSingle
                            ref="editImageRef"
                            v-model="editForm.image"
                            label="內容圖（可選）"
                            upload-endpoint="/upload/bicycle"
                            :preview-base-url="`${apiBase}/uploads/bicycle/`"
                            preview-aspect-ratio="1/1" />
                        <UFormField label="排序">
                            <UInput
                                v-model="editForm.sort"
                                type="number"
                                class="w-full" />
                        </UFormField>
                        <div class="flex justify-end gap-2">
                            <UButton
                                label="取消"
                                variant="outline"
                                @click="editModalOpen = false" />
                            <UButton
                                label="儲存"
                                color="primary"
                                :disabled="editSaveDisabled"
                                @click="saveEditBicycle" />
                        </div>
                    </div>
                </template>
            </UModal>

            <DeleteConfirmModal
                v-model:open="deleteConfirmModalOpen"
                title="確認刪除"
                description="確定要刪除此筆自行車資料嗎？此操作無法復原。"
                :is-disabled="deleteIsDisabled"
                :on-confirm="handleConfirmDelete" />
        </template>
    </PageMain>
</template>
