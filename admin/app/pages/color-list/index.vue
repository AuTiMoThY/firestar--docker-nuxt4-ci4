<script setup lang="ts">
import type { TableColumn } from "@nuxt/ui";
import { h, resolveComponent } from "vue";
import ColorListModal from "~/components/App/ColorList/ColorListModal.vue";
import type { ColorListItem } from "~/composables/useAppColorList";
import { getPaginationRowModel } from "@tanstack/table-core";

definePageMeta({
    middleware: ["auth", "permission"]
});

const title = "顏色清單管理";
useSeoMeta({
    title
});

const UButton = resolveComponent("UButton");
const { hasPermission, isSuperAdmin } = usePermission();
const canEdit = computed(() => isSuperAdmin() || hasPermission("color-list.edit"));
const { data, loading, fetchData, deleteItem } = useAppColorList();

const addModalOpen = ref(false);
const editModalOpen = ref(false);
const deleteConfirmModalOpen = ref(false);
const deleteIsDisabled = ref(false);
const currentEditItem = ref<ColorListItem | null>(null);
const deleteTarget = ref<ColorListItem | null>(null);
const tableRef = useTemplateRef<{
    tableApi?: {
        getFilteredRowModel: () => { rows: { length: number } };
        getState: () => { pagination: { pageIndex: number } };
        setPageIndex: (index: number) => void;
        setPageSize?: (size: number) => void;
    };
}>("tableRef");

const filterClNo = ref<string | undefined>(undefined);

/** 篩選用：不重複的編號選項（依 cl_no 排序） */
const filterClNoOptions = computed(() => {
    const set = new Set(
        (data.value || []).map((item) => item.cl_no).filter(Boolean)
    );
    return [...set].sort((a, b) =>
        (a || "").localeCompare(b || "", undefined, { numeric: true })
    );
});

/** 篩選並排序後的完整列表（供 UTable 分頁使用） */
const filteredAndSortedList = computed(() => {
    const list = data.value || [];
    const filtered = filterClNo.value
        ? list.filter((item) => item.cl_no === filterClNo.value)
        : list;
    return [...filtered].sort((a, b) =>
        (a.cl_no || "").localeCompare(b.cl_no || "", undefined, {
            numeric: true
        })
    );
});

const pagination = ref({
    pageIndex: 0,
    pageSize: 10
});

/** 每頁筆數選項 */
const pageSizeOptions = [
    { label: "10", value: 10 },
    { label: "20", value: 20 },
    { label: "50", value: 50 },
    { label: "100", value: 100 }
];

const selectedPageSize = computed({
    get: () =>
        pageSizeOptions.find((o) => o.value === pagination.value.pageSize) ??
        pageSizeOptions[0],
    set: (v) => {
        const newSize =
            typeof v === "object" && v != null && "value" in v
                ? (v as { value: number }).value
                : typeof v === "number"
                ? v
                : undefined;
        if (newSize != null) {
            pagination.value.pageSize = newSize;
            pagination.value.pageIndex = 0;
            tableRef?.value?.tableApi?.setPageSize?.(newSize);
        }
    }
});

const totalItems = computed<number>(
    () => tableRef?.value?.tableApi?.getFilteredRowModel().rows.length ?? 0
);

const pageSize = computed(() => pagination.value.pageSize);

/** 顯示範圍文字（例：1–10 / 共 25 筆） */
const rangeText = computed(() => {
    const total = totalItems.value;
    if (total === 0) return "0 筆";
    const pageIndex =
        tableRef?.value?.tableApi?.getState().pagination.pageIndex ?? 0;
    const size = pageSize.value;
    const start = pageIndex * size + 1;
    const end = Math.min((pageIndex + 1) * size, total);
    return `${start}–${end} / 共 ${total} 筆`;
});

const resetPage = () => {
    pagination.value.pageIndex = 0;
};

/** 篩選變更時回到第一頁 */
watch(filterClNo, resetPage);

const columns: TableColumn<ColorListItem>[] = [
    {
        accessorKey: "cl_no",
        header: ({ column }) => {
            let isSorted = column.getIsSorted();

            return h(UButton, {
                color: "neutral",
                variant: "ghost",
                label: "編號",
                icon: isSorted
                    ? isSorted === "asc"
                        ? "i-lucide-arrow-up-narrow-wide"
                        : "i-lucide-arrow-down-wide-narrow"
                    : "i-lucide-arrow-up-down",
                class: "-mx-2.5",
                onClick: () => {
                    if (isSorted === "asc") {
                        column.toggleSorting(true);
                    } else if (isSorted === "desc") {
                        column.clearSorting();
                    } else {
                        column.toggleSorting(false);
                    }
                }
            });
        }
    },
    {
        accessorKey: "cl_name",
        header: ({ column }) => {
            let isSorted = column.getIsSorted();

            return h(UButton, {
                color: "neutral",
                variant: "ghost",
                label: "名稱",
                icon: isSorted
                    ? isSorted === "asc"
                        ? "i-lucide-arrow-up-narrow-wide"
                        : "i-lucide-arrow-down-wide-narrow"
                    : "i-lucide-arrow-up-down",
                class: "-mx-2.5",
                onClick: () => {
                    if (isSorted === "asc") {
                        column.toggleSorting(true);
                    } else if (isSorted === "desc") {
                        column.clearSorting();
                    } else {
                        column.toggleSorting(false);
                    }
                }
            });
        }
     },
    {
        header: "操作",
        cell: ({ row }) => {
            if (!canEdit.value) return h("span", { class: "text-default-400" }, "—");
            return h("div", { class: "flex items-center gap-2" }, [
                h(UButton, {
                    icon: "i-lucide-pencil",
                    label: "修改",
                    color: "primary",
                    size: "xs",
                    onClick: () => handleEdit(row.original)
                }),
                h(UButton, {
                    icon: "i-lucide-trash-2",
                    label: "刪除",
                    color: "error",
                    variant: "outline",
                    size: "xs",
                    onClick: () => handleDelete(row.original)
                })
            ]);
        }
    }
];

const handleAddSuccess = async () => {
    await fetchData();
};
const handleEditSuccess = async () => {
    await fetchData();
    editModalOpen.value = false;
    currentEditItem.value = null;
};

const handleEdit = (item: ColorListItem) => {
    currentEditItem.value = item;
    editModalOpen.value = true;
};

const handleDelete = (item: ColorListItem) => {
    deleteTarget.value = item;
    deleteConfirmModalOpen.value = true;
};

const confirmDelete = async () => {
    if (!deleteTarget.value) return;
    deleteIsDisabled.value = true;
    await deleteItem(deleteTarget.value, {
        onSuccess: async () => {
            await fetchData();
        }
    });
    deleteConfirmModalOpen.value = false;
    deleteTarget.value = null;
    deleteIsDisabled.value = false;
};

onMounted(() => {
    fetchData();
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
                        v-if="canEdit"
                        label="新增顏色"
                        color="primary"
                        icon="i-lucide-plus"
                        @click="addModalOpen = true" />
                </template>
            </UDashboardNavbar>
            <UDashboardToolbar>
                <USelectMenu
                    v-model="filterClNo"
                    placeholder="篩選編號"
                    :items="filterClNoOptions"
                    clear
                    class="w-48" />
            </UDashboardToolbar>
        </template>
        <template #body>
            <UTable
                ref="tableRef"
                :data="filteredAndSortedList"
                :columns="columns"
                :loading="loading"
                v-model:pagination="pagination"
                :pagination-options="{
                    getPaginationRowModel: getPaginationRowModel()
                }"
                sticky />

            <div
                v-if="totalItems > 0"
                class="mt-4 flex flex-wrap items-center justify-between gap-3">
                <div class="flex items-center gap-3">
                    <span class="text-sm text-default">每頁</span>
                    <USelectMenu
                        v-model="selectedPageSize"
                        :items="pageSizeOptions"
                        option-attribute="label"
                        value-attribute="value"
                        class="w-20" />
                    <span class="text-sm text-default"
                        >筆 · {{ rangeText }}</span
                    >
                </div>
                <UPagination
                    :default-page="
                        (tableRef?.tableApi?.getState().pagination.pageIndex ||
                            0) + 1
                    "
                    :items-per-page="pageSize"
                    :total="totalItems"
                    :show-edges="true"
                    @update:page="(p: number) => tableRef?.tableApi?.setPageIndex(p - 1)" />
            </div>
        </template>
    </PageMain>

    <ColorListModal
        v-model:open="addModalOpen"
        mode="add"
        @added="handleAddSuccess" />

    <ColorListModal
        v-model:open="editModalOpen"
        mode="edit"
        :item="currentEditItem"
        @updated="handleEditSuccess" />

    <DeleteConfirmModal
        v-model:open="deleteConfirmModalOpen"
        title="確認刪除"
        :description="
            deleteTarget
                ? `確定要刪除「${deleteTarget.cl_no} - ${deleteTarget.cl_name}」嗎？`
                : ''
        "
        :is-disabled="deleteIsDisabled"
        :on-confirm="confirmDelete" />
</template>
