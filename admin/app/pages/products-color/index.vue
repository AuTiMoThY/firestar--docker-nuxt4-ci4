<script setup lang="ts">
import type { TableColumn } from "@nuxt/ui";
import type { Column } from "@tanstack/vue-table";
import type { ProductsColorItem } from "~/composables/useAppProductsColor";
import { h, resolveComponent } from "vue";
import ProductsColorModal from "~/components/App/ProductsColor/ProductsColorModal.vue";
import { getPaginationRowModel } from "@tanstack/table-core";

definePageMeta({
    middleware: ["auth", "permission"]
});

const title = "款號/顏色管理";
useSeoMeta({
    title
});

const UButton = resolveComponent("UButton");
const { hasPermission, isSuperAdmin } = usePermission();
const canEdit = computed(() => isSuperAdmin() || hasPermission("products-color.edit"));
const { data, loading, fetchData, deleteItem } = useAppProductsColor();

const addModalOpen = ref(false);
const editModalOpen = ref(false);
const deleteConfirmModalOpen = ref(false);
const deleteIsDisabled = ref(false);
const currentEditItem = ref<ProductsColorItem | null>(null);
const deleteTarget = ref<ProductsColorItem | null>(null);
const tableRef = useTemplateRef<{
    tableApi?: {
        getFilteredRowModel: () => { rows: { length: number } };
        getState: () => { pagination: { pageIndex: number } };
        setPageIndex: (index: number) => void;
        setPageSize?: (size: number) => void;
    };
}>("tableRef");

const filterStylenum = ref<string | undefined>(undefined);
const filterCNo = ref<string | undefined>(undefined);

/** 款號選項：初次全量載入後記錄，供篩選下拉使用 */
const allStylenumOptions = ref<string[]>([]);
/** 編號選項：初次全量載入後記錄，供篩選下拉使用 */
const allCNoOptions = ref<string[]>([]);

const filterStylenumOptions = computed(() => {
    return [...allStylenumOptions.value].sort((a, b) =>
        (a || "").localeCompare(b || "", undefined, { numeric: true })
    );
});

const filterCNoOptions = computed(() => {
    return [...allCNoOptions.value].sort((a, b) =>
        (a || "").localeCompare(b || "", undefined, { numeric: true })
    );
});

const fetchParams = computed(() => ({
    searchStyleNum: filterStylenum.value?.trim() || undefined,
    searchCNo: filterCNo.value?.trim() || undefined,
    sortby: "stylenum" as const
}));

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

const columns: TableColumn<ProductsColorItem>[] = [
    {
        accessorKey: "c_no",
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
    { accessorKey: "c_name", header: "名稱" },
    { accessorKey: "c_stylenum", header: "款號" },
    {
        accessorKey: "c_pic",
        header: "圖片",
        cell: ({ row }) => {
            const picUrl = (row.original as ProductsColorItem).pic_url;
            if (!picUrl) return h("span", { class: "text-gray-400" }, "—");
            return h("img", {
                src: picUrl,
                alt: "圖",
                class: "h-10 w-10 rounded object-cover"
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
                    onClick: () => handleEdit(row.original as ProductsColorItem)
                }),
                h(UButton, {
                    icon: "i-lucide-trash-2",
                    label: "刪除",
                    color: "error",
                    variant: "outline",
                    size: "xs",
                    onClick: () =>
                        handleDelete(row.original as ProductsColorItem)
                })
            ]);
        }
    }
];

const handleAddSuccess = async () => {
    await fetchData(fetchParams.value);
    await loadInitial();
};
const handleEditSuccess = async () => {
    await fetchData(fetchParams.value);
    await loadInitial();
    editModalOpen.value = false;
    currentEditItem.value = null;
};

const handleEdit = (item: ProductsColorItem) => {
    currentEditItem.value = item;
    editModalOpen.value = true;
};

const handleDelete = (item: ProductsColorItem) => {
    deleteTarget.value = item;
    deleteConfirmModalOpen.value = true;
};

const confirmDelete = async () => {
    if (!deleteTarget.value) return;
    deleteIsDisabled.value = true;
    await deleteItem(deleteTarget.value, {
        onSuccess: async () => {
            await fetchData(fetchParams.value);
            await loadInitial();
        }
    });
    deleteConfirmModalOpen.value = false;
    deleteTarget.value = null;
    deleteIsDisabled.value = false;
};

/** 篩選款號或編號變更時重新取得列表並回到第一頁 */
watch([filterStylenum, filterCNo], () => {
    resetPage();
    fetchData(fetchParams.value);
});

const loadInitial = async () => {
    await fetchData({ sortby: "stylenum" });
    const list = data.value || [];
    allStylenumOptions.value = [
        ...new Set(list.map((r) => r.c_stylenum).filter(Boolean))
    ];
    allCNoOptions.value = [...new Set(list.map((r) => r.c_no).filter(Boolean))];
    if (filterStylenum.value?.trim() || filterCNo.value?.trim()) {
        await fetchData(fetchParams.value);
    }
};

const pagination = ref({
    pageIndex: 0,
    pageSize: 10
});

onMounted(() => {
    loadInitial();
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
                        label="加入顏色"
                        color="primary"
                        icon="i-lucide-plus"
                        @click="addModalOpen = true" />
                </template>
            </UDashboardNavbar>
            <UDashboardToolbar>
                <div class="flex items-center gap-3">
                    <USelectMenu
                        v-model="filterCNo"
                        placeholder="篩選編號"
                        :items="filterCNoOptions"
                        clear
                        class="w-48" />
                    <USelectMenu
                        v-model="filterStylenum"
                        placeholder="篩選款號"
                        :items="filterStylenumOptions"
                        clear
                        class="w-48" />
                </div>
            </UDashboardToolbar>
        </template>
        <template #body>
            <UTable
                ref="tableRef"
                :data="data"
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

    <ProductsColorModal
        v-model:open="addModalOpen"
        mode="add"
        @added="handleAddSuccess" />

    <ProductsColorModal
        v-model:open="editModalOpen"
        mode="edit"
        :item="currentEditItem"
        @updated="handleEditSuccess" />

    <DeleteConfirmModal
        v-model:open="deleteConfirmModalOpen"
        title="確認刪除"
        :description="
            deleteTarget
                ? `確定要刪除「${deleteTarget.c_stylenum} - ${deleteTarget.c_name}」嗎？`
                : ''
        "
        :is-disabled="deleteIsDisabled"
        :on-confirm="confirmDelete" />
</template>
