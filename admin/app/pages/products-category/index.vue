<script setup lang="ts">
import { useSortable } from "@vueuse/integrations/useSortable";
import ProductCategoryLevelModal from "~/components/App/ProductCategory/LevelModal.vue";
import ProductCategoryTreeTableRow from "~/components/App/ProductCategory/TreeTableRow.vue";

definePageMeta({
    middleware: ["auth", "permission"]
});

const title = "產品類別管理";
useSeoMeta({
    title
});


const { hasPermission, isSuperAdmin } = usePermission();
const canEdit = computed(() => isSuperAdmin() || hasPermission("products-category.edit"));
const { data, loading, fetchData, updateSortOrder, batchSaveSortOrder, deleteLevel } =
    useAppProductsCategory();

const rootBodyRef = ref<HTMLElement | null>(null);
const sortDirty = ref(false);

const addRootModalOpen = ref(false);
const addSubLevelModalOpen = ref(false);
const editModalOpen = ref(false);
const deleteConfirmModalOpen = ref(false);
const deleteIsDisabled = ref(false);
const deleteTarget = ref<{ id: string; label: string } | null>(null);
const currentParentLevel = ref<any>(null);
const currentEditLevel = ref<any>(null);
const isExpanded = ref(true);

const rootLevels = computed(() => (data.value || []).filter(Boolean));

const handleModalSuccess = async () => {
    await fetchData();
    await nextTick();
    setupRootSortable();
};

const handleDelete = (level: any) => {
    deleteTarget.value = { id: level.id, label: level.label };
    deleteConfirmModalOpen.value = true;
};

const confirmDelete = async () => {
    if (!deleteTarget.value) return;
    deleteIsDisabled.value = true;
    await deleteLevel(deleteTarget.value, {
        onSuccess: async () => {
            await fetchData();
            await nextTick();
            setupRootSortable();
        }
    });
    deleteConfirmModalOpen.value = false;
    deleteTarget.value = null;
    deleteIsDisabled.value = false;
};

const handleEdit = (level: any) => {
    currentEditLevel.value = level;
    editModalOpen.value = true;
};

const handleAddSub = (level: any) => {
    currentParentLevel.value = level;
    addSubLevelModalOpen.value = true;
};

const handleUpdateSortOrder = async (list: any[]) => {
    await updateSortOrder(list);
};

const setupRootSortable = () => {
    if (!rootBodyRef.value) return;
    useSortable(rootBodyRef, data, {
        handle: "tr[data-depth='0'] .drag-handle",
        animation: 150,
        draggable: "tr[data-depth='0']",
        fallbackOnBody: true,
        swapThreshold: 0.65,
        onUpdate: async (evt: any) => {
            const list = data.value || [];
            const rows = (Array.from(rootBodyRef.value?.querySelectorAll("tr[data-depth='0']") ?? []) || []) as HTMLElement[];
            const idsAfterDom = rows.map((r) => r.dataset.levelId).filter(Boolean);
            const map = new Map(list.filter((x: any) => x?.id != null).map((x: any) => [String(x.id), x]));
            const newList = idsAfterDom.map((id) => map.get(String(id))).filter(Boolean);
            if (!newList.length || newList.length !== map.size) {
                await fetchData();
                await nextTick();
                setupRootSortable();
                return;
            }
            data.value = [...newList];
            sortDirty.value = true;
            await nextTick();
            setupRootSortable();
        }
    });
};

const onSortCompleted = () => {
    sortDirty.value = true;
    setupRootSortable();
};

const handleSaveSortOrder = async () => {
    await batchSaveSortOrder(data.value || []);
    sortDirty.value = false;
    await nextTick();
    setupRootSortable();
};

onMounted(async () => {
    await fetchData();
    await nextTick();
    setupRootSortable();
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
                        v-if="canEdit && sortDirty"
                        label="更新排序"
                        color="success"
                        variant="solid"
                        icon="i-lucide-save"
                        @click="handleSaveSortOrder" />
                    <UButton
                        v-if="canEdit"
                        label="新增第一層類別"
                        color="primary"
                        icon="i-lucide-plus"
                        @click="addRootModalOpen = true" />
                </template>
            </UDashboardNavbar>
        </template>
        <template #body>
            <div v-if="loading" class="flex items-center justify-center py-12">
                <UIcon name="i-lucide-loader-2" class="w-6 h-6 animate-spin" />
            </div>
            <div v-else>
                <div class="block md:hidden space-y-3">
                    <template v-for="(level, idx) in rootLevels" :key="level?.id ?? `root-${idx}`">
                        <ProductCategoryTreeTableRow
                            v-if="level"
                            :level="level"
                            :depth="0"
                            :is-expanded="isExpanded"
                            :can-edit="canEdit"
                            :on-edit="handleEdit"
                            :on-add-sub="handleAddSub"
                            :on-update-sort-order="handleUpdateSortOrder"
                            :on-delete="handleDelete"
                            @refresh="fetchData"
                            @sort-completed="onSortCompleted" />
                    </template>
                    <div
                        v-if="!loading && data.length === 0"
                        class="flex items-center justify-center py-12 text-gray-500">
                        暫無資料
                    </div>
                </div>
                <div class="hidden md:block overflow-x-auto">
                    <table class="w-full table-fixed border-separate border-spacing-0 text-sm">
                        <thead>
                            <tr class="bg-elevated/50">
                                <th
                                    class="py-2 px-4 text-left first:rounded-l-lg last:rounded-r-lg border-y border-default first:border-l last:border-r">
                                    類別名稱
                                </th>
                                <th
                                    class="py-2 px-4 text-left border-y border-default first:border-l last:border-r">
                                    操作
                                </th>
                            </tr>
                        </thead>
                        <tbody ref="rootBodyRef">
                            <template v-for="(level, idx) in rootLevels" :key="level?.id ?? `root-${idx}`">
                                <ProductCategoryTreeTableRow
                                    v-if="level"
                                    :level="level"
                                    :depth="0"
                                    :is-expanded="isExpanded"
                                    :can-edit="canEdit"
                                    :on-edit="handleEdit"
                                    :on-add-sub="handleAddSub"
                                    :on-update-sort-order="handleUpdateSortOrder"
                                    :on-delete="handleDelete"
                                    @refresh="fetchData"
                                    @sort-completed="onSortCompleted" />
                            </template>
                        </tbody>
                    </table>
                    <div
                        v-if="!loading && data.length === 0"
                        class="flex items-center justify-center py-12 text-gray-500">
                        暫無資料
                    </div>
                </div>
            </div>
        </template>
    </PageMain>

    <ProductCategoryLevelModal v-model:open="addRootModalOpen" mode="add-root" @added="handleModalSuccess" />

    <ProductCategoryLevelModal
        v-model:open="addSubLevelModalOpen"
        mode="add-sub"
        :parent-id="currentParentLevel?.id ? parseInt(currentParentLevel.id, 10) : 0"
        :parent-name="currentParentLevel?.label"
        @added="handleModalSuccess" />

    <ProductCategoryLevelModal
        v-model:open="editModalOpen"
        mode="edit"
        :level="currentEditLevel"
        @updated="handleModalSuccess" />

    <DeleteConfirmModal
        v-model:open="deleteConfirmModalOpen"
        title="確認刪除"
        :description="deleteTarget ? `確定要刪除「${deleteTarget.label}」嗎？` : ''"
        :is-disabled="deleteIsDisabled"
        :on-confirm="confirmDelete" />
</template>
