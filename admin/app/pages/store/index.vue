<script lang="ts" setup>
import type { Ref } from "vue";
import { useSortable } from "@vueuse/integrations/useSortable";
import type { StoreItem } from "~/composables/useAppStore";
import { STORE_AREA_OPTIONS } from "~/composables/useAppStore";
import StoreModal from "~/components/App/Store/StoreModal.vue";
import DeleteConfirmModal from "~/components/DeleteConfirmModal.vue";

definePageMeta({
    middleware: ["auth", "permission"]
});

const title = "經銷據點";
useSeoMeta({ title });

const { hasPermission, isSuperAdmin } = usePermission();
const canEdit = computed(() => isSuperAdmin() || hasPermission("store.edit"));

const { data, loading, fetchData, deleteItem, updateSortOrder, updateLoading } =
    useAppStore();

const selectedArea = ref<"north" | "middle" | "south" | "east" | "islands">(
    "north"
);
const areaList = STORE_AREA_OPTIONS;

const filterStore = ref("");

const list = ref<StoreItem[]>([]);
const listBodyRef = ref<HTMLElement | null>(null);
const listSortDirty = ref(false);
let listSortableStop: (() => void) | null = null;

/** 依門市名稱搜尋後的列表 */
const displayList = computed(() => {
    const q = filterStore.value.trim().toLowerCase();
    if (!q) return list.value;
    return list.value.filter((item) =>
        (item.store || "").toLowerCase().includes(q)
    );
});

/** 表格顯示資料：無搜尋用 list（可拖曳），有搜尋用 displayList */
const tableData = computed(() =>
    filterStore.value.trim() ? displayList.value : list.value
);

const loadList = async () => {
    listSortableStop?.();
    listSortableStop = null;
    await fetchData(selectedArea.value);
    list.value = [...(data.value ?? [])];
    listSortDirty.value = false;
    await nextTick();
    if (list.value.length > 0 && !filterStore.value.trim()) {
        setupListSortable();
    }
};

function setupListSortable() {
    if (!listBodyRef.value) return;
    listSortableStop?.();
    const sortable = useSortable(listBodyRef as Ref<HTMLElement>, list, {
        handle: ".list-drag-handle",
        animation: 150,
        draggable: "tr",
        fallbackOnBody: true,
        swapThreshold: 0.65,
        onUpdate: async () => {
            const currentList = list.value || [];
            const rows = (Array.from(
                listBodyRef.value?.querySelectorAll("tr[data-store-id]") ?? []
            ) || []) as HTMLElement[];
            const idsAfterDom = rows
                .map((r) => r.dataset.storeId)
                .filter(Boolean);
            const map = new Map(
                currentList
                    .filter((x) => x && x.id != null)
                    .map((x) => [String(x.id), x])
            );
            const newList = idsAfterDom
                .map((id) => map.get(String(id)))
                .filter(Boolean) as StoreItem[];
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
    } as Parameters<typeof useSortable>[2]);
    listSortableStop = sortable.stop;
}

async function saveListSortOrder() {
    const orderList = list.value.map((item, i) => ({
        id: item.id,
        sort_order: i
    }));
    const ok = await updateSortOrder(orderList);
    if (ok) {
        listSortDirty.value = false;
        await loadList();
    }
}

watch(selectedArea, () => {
    loadList();
});

watch(filterStore, () => {
    const hasFilter = !!filterStore.value.trim();
    if (hasFilter) {
        listSortableStop?.();
        listSortableStop = null;
    } else {
        nextTick(() => {
            if (list.value.length > 0) setupListSortable();
        });
    }
});

const addModalOpen = ref(false);
const editModalOpen = ref(false);
const editItem = ref<StoreItem | null>(null);
const deleteConfirmOpen = ref(false);
const deleteTarget = ref<StoreItem | null>(null);
const deleteDisabled = ref(false);

const handleAddSuccess = async () => {
    await loadList();
};

const handleEditSuccess = async () => {
    await loadList();
    editModalOpen.value = false;
    editItem.value = null;
};

const openEdit = (item: StoreItem) => {
    editItem.value = item;
    editModalOpen.value = true;
};

const openDelete = (item: StoreItem) => {
    deleteTarget.value = item;
    deleteConfirmOpen.value = true;
};

const confirmDelete = async () => {
    if (!deleteTarget.value) return;
    deleteDisabled.value = true;
    await deleteItem(deleteTarget.value, { onSuccess: loadList });
    deleteConfirmOpen.value = false;
    deleteTarget.value = null;
    deleteDisabled.value = false;
};

onMounted(() => {
    loadList();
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
                        label="新增據點"
                        color="primary"
                        icon="i-lucide-plus"
                        @click="addModalOpen = true" />
                </template>
            </UDashboardNavbar>
            <UDashboardToolbar>
                <div class="flex flex-col gap-2 py-4">
                    <UInput
                        v-model="filterStore"
                        placeholder="搜尋門市名稱"
                        clear
                        class="w-48">
                        <template v-if="filterStore?.length" #trailing>
                            <UButton
                                color="neutral"
                                variant="link"
                                size="sm"
                                icon="i-lucide-circle-x"
                                aria-label="Clear input"
                                @click="filterStore = ''" />
                        </template>
                    </UInput>
                    <div class="flex flex-wrap items-center gap-2">
                        <UButton
                            v-for="area in areaList"
                            :key="area.value"
                            :label="area.label"
                            :color="
                                selectedArea === area.value
                                    ? 'primary'
                                    : 'neutral'
                            "
                            :variant="
                                selectedArea === area.value
                                    ? 'solid'
                                    : 'outline'
                            "
                            @click="selectedArea = area.value" />
                    </div>
                </div>
            </UDashboardToolbar>
        </template>
        <template #body>
            <div class="overflow-x-auto">
                <table
                    class="w-full min-w-[600px] border border-default rounded-lg overflow-hidden">
                    <thead>
                        <tr class="bg-default-100 text-left">
                            <th v-if="canEdit" class="w-10 px-2 py-3" />
                            <th class="px-4 py-3 font-medium">門市名稱</th>
                            <th class="px-4 py-3 font-medium">地址</th>
                            <th class="px-4 py-3 font-medium">電話</th>
                            <th v-if="canEdit" class="px-4 py-3 font-medium w-32">操作</th>
                        </tr>
                    </thead>
                    <tbody ref="listBodyRef">
                        <template v-if="loading">
                            <tr class="border-t border-default">
                                <td
                                    :colspan="canEdit ? 5 : 4"
                                    class="px-4 py-8 text-center text-default-500">
                                    載入中…
                                </td>
                            </tr>
                        </template>
                        <template v-else-if="list.length === 0">
                            <tr class="border-t border-default">
                                <td
                                    :colspan="canEdit ? 5 : 4"
                                    class="px-4 py-8 text-center text-default-500">
                                    {{ canEdit ? '此地區尚無據點，請點「新增據點」新增。' : '此地區尚無據點。' }}
                                </td>
                            </tr>
                        </template>
                        <template v-else-if="tableData.length === 0">
                            <tr class="border-t border-default">
                                <td
                                    :colspan="canEdit ? 5 : 4"
                                    class="px-4 py-8 text-center text-default-500">
                                    找不到符合「{{ filterStore.trim() }}」的據點
                                </td>
                            </tr>
                        </template>
                        <template v-else>
                            <tr
                                v-for="row in tableData"
                                :key="row.id"
                                :data-store-id="row.id"
                                class="border-t border-default hover:bg-default-50">
                                <td v-if="canEdit" class="px-2 py-3 border-t border-default">
                                    <span
                                        class="list-drag-handle inline-flex cursor-grab touch-none text-default-400 hover:text-default-600 active:cursor-grabbing"
                                        aria-label="拖曳以調整順序">
                                        <UIcon
                                            name="i-lucide-grip-vertical"
                                            class="h-4 w-4" />
                                    </span>
                                </td>
                                <td class="px-4 py-3">{{ row.store }}</td>
                                <td class="px-4 py-3">{{ row.addr }}</td>
                                <td class="px-4 py-3">{{ row.phone }}</td>
                                <td v-if="canEdit" class="px-4 py-3">
                                    <div class="flex items-center gap-2">
                                        <UButton
                                            icon="i-lucide-pencil"
                                            label="修改"
                                            color="primary"
                                            size="xs"
                                            @click="openEdit(row)" />
                                        <UButton
                                            icon="i-lucide-trash-2"
                                            label="刪除"
                                            color="error"
                                            variant="outline"
                                            size="xs"
                                            @click="openDelete(row)" />
                                    </div>
                                </td>
                            </tr>
                        </template>
                    </tbody>
                </table>
            </div>
        </template>
    </PageMain>

    <StoreModal
        v-model:open="addModalOpen"
        mode="add"
        :default-area="selectedArea"
        @added="handleAddSuccess" />

    <StoreModal
        v-model:open="editModalOpen"
        mode="edit"
        :item="editItem"
        @updated="handleEditSuccess" />

    <DeleteConfirmModal
        v-model:open="deleteConfirmOpen"
        title="確認刪除"
        :description="
            deleteTarget ? `確定要刪除「${deleteTarget.store}」嗎？` : ''
        "
        :is-disabled="deleteDisabled"
        :on-confirm="confirmDelete" />
</template>
