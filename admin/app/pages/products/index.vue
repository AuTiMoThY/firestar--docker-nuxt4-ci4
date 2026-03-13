<script setup lang="ts">
import type { TableColumn } from "@nuxt/ui";
import { h, resolveComponent } from "vue";
import type { ProductListItem } from "~/composables/useAppProducts";
import { getPaginationRowModel } from "@tanstack/table-core";

definePageMeta({
    middleware: ["auth", "permission"]
});

const title = "商品管理";
useSeoMeta({
    title
});

const router = useRouter();
const UButton = resolveComponent("UButton");
const { hasPermission, isSuperAdmin } = usePermission();
const canEdit = computed(() => isSuperAdmin() || hasPermission("products.edit"));
const { data, loading, fetchData, deleteProduct } = useAppProducts();
const { data: categoryTree, fetchData: fetchCategories } =
    useAppProductsCategory();

/** 從樹狀分類建立 id -> [第一層, 第二層, 第三層] 的對照 */
function buildCategoryIdToPath(
    nodes: any[],
    parentPath: string[] = []
): Record<string, string[]> {
    const map: Record<string, string[]> = {};
    if (!nodes?.length) return map;
    for (const node of nodes) {
        const path = [...parentPath, node?.label ?? ""].filter(Boolean);
        if (node?.id != null) map[String(node.id)] = path;
        if (node?.children?.length) {
            Object.assign(map, buildCategoryIdToPath(node.children, path));
        }
    }
    return map;
}

const categoryIdToPath = computed(() =>
    buildCategoryIdToPath(categoryTree.value || [])
);

/** 從樹中依 id 找節點 */
function findNodeById(nodes: any[], id: number | null): any {
    if (id == null || !nodes?.length) return null;
    for (const node of nodes) {
        if (Number(node?.id) === id) return node;
        const found = findNodeById(node?.children || [], id);
        if (found) return found;
    }
    return null;
}

/** 篩選用三層分類 */
const filterCategoryLevel1 = ref<number | null>(null);
const filterCategoryLevel2 = ref<number | null>(null);
const filterCategoryLevel3 = ref<number | null>(null);

const filterLevel1Options = computed(() =>
    (categoryTree.value || []).map((n: any) => ({
        value: Number(n.id),
        label: n?.label ?? ""
    }))
);
const filterLevel2Options = computed(() => {
    if (filterCategoryLevel1.value == null) return [];
    const node = findNodeById(
        categoryTree.value || [],
        filterCategoryLevel1.value
    );
    return (node?.children || []).map((n: any) => ({
        value: Number(n.id),
        label: n?.label ?? ""
    }));
});
const filterLevel3Options = computed(() => {
    if (filterCategoryLevel2.value == null) return [];
    const node = findNodeById(
        categoryTree.value || [],
        filterCategoryLevel2.value
    );
    return (node?.children || []).map((n: any) => ({
        value: Number(n.id),
        label: n?.label ?? ""
    }));
});

/** 篩選時傳給 API 的分類 ID：每選一層就篩選，送目前選到的最深一層（第一層 / 第二層 / 第三層皆可，後端會解析該節點下所有葉子再篩選） */
const filterCategoryId = computed(() => {
    const l3 = filterCategoryLevel3.value;
    const l2 = filterCategoryLevel2.value;
    const l1 = filterCategoryLevel1.value;
    const id = l3 ?? l2 ?? l1;
    return id != null && id > 0 ? id : undefined;
});

/** 供 USelectMenu 綁定的選項物件（組件預期 modelValue 為 option 或 undefined） */
const selectedFilterLevel1 = computed(() => {
    const id = filterCategoryLevel1.value;
    if (id == null) return undefined;
    return filterLevel1Options.value.find(
        (o: { value: number }) => o.value === id
    );
});
const selectedFilterLevel2 = computed(() => {
    const id = filterCategoryLevel2.value;
    if (id == null) return undefined;
    return filterLevel2Options.value.find(
        (o: { value: number }) => o.value === id
    );
});
const selectedFilterLevel3 = computed(() => {
    const id = filterCategoryLevel3.value;
    if (id == null) return undefined;
    return filterLevel3Options.value.find(
        (o: { value: number }) => o.value === id
    );
});

const deleteConfirmModalOpen = ref(false);
const deleteTarget = ref<ProductListItem | null>(null);
const deleteIsDisabled = ref(false);
const tableRef = useTemplateRef<{
    tableApi?: {
        getFilteredRowModel: () => { rows: { length: number } };
        getState: () => { pagination: { pageIndex: number } };
        setPageIndex: (index: number) => void;
        setPageSize?: (size: number) => void;
    };
}>("tableRef");

const filterStylenum = ref<string | undefined>(undefined);

/** 款號選項：初次全量載入後記錄，供篩選下拉使用 */
const allStylenumOptions = ref<string[]>([]);

const filterStylenumOptions = computed(() => {
    return [...allStylenumOptions.value].sort((a, b) =>
        (a || "").localeCompare(b || "", undefined, { numeric: true })
    );
});

const fetchParams = computed(() => ({
    searchStyleNum: filterStylenum.value?.trim() || undefined,
    categoryId: filterCategoryId.value
}));

/** 每頁筆數選項 */
const pageSizeOptions = [
    { label: "10", value: 10 },
    { label: "20", value: 20 },
    { label: "50", value: 50 },
    { label: "100", value: 100 }
];

/** 一進頁面就顯示第 2 頁（pageIndex 為 0-based，1 = 第 2 頁） */
const INITIAL_PAGE_INDEX = 0;
const pagination = ref({
    pageIndex: INITIAL_PAGE_INDEX,
    pageSize: 10
});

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

const columns: TableColumn<ProductListItem>[] = [
    {
        accessorKey: "id",
        header: ({ column }) => {
            const isSorted = column.getIsSorted();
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
        accessorKey: "year",
        header: ({ column }) => {
            const isSorted = column.getIsSorted();
            return h(UButton, {
                color: "neutral",
                variant: "ghost",
                label: "年份",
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
        accessorKey: "style_num",
        header: ({ column }) => {
            const isSorted = column.getIsSorted();
            return h(UButton, {
                color: "neutral",
                variant: "ghost",
                label: "款號",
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
        accessorKey: "main_color_pic_url",
        header: "圖片",
        cell: ({ row }) => {
            const url = (row.original as ProductListItem).main_color_pic_url;
            if (!url) return h("span", { class: "text-gray-400" }, "—");
            return h("img", {
                src: url,
                alt: "圖",
                class: "h-12 w-12 rounded object-cover"
            });
        }
    },
    {
        accessorKey: "name_tw",
        header: "名稱",
        cell: ({ row }) => {
            const item = row.original as ProductListItem;
            const tw = item.name_tw || "";
            const en = item.name_en || "";
            return h(
                "div",
                { class: "flex flex-col gap-0.5" },
                [
                    tw ? h("span", { class: "font-medium" }, tw) : null,
                    en
                        ? h("span", { class: "text-sm text-gray-500" }, en)
                        : null
                ].filter(Boolean)
            );
        }
    },
    {
        accessorKey: "category_id",
        header: "分類",
        cell: ({ row }) => {
            const item = row.original as ProductListItem;
            const ids = (item.category_id || "")
                .split(",")
                .map((s) => s.trim())
                .filter(Boolean);
            const paths = ids.map((id) => categoryIdToPath.value[id] ?? []);
            if (paths.length === 0 || paths.every((p) => p.length === 0)) {
                return h("span", { class: "text-gray-400" }, "—");
            }
            return h(
                "div",
                { class: "flex flex-col gap-2" },
                paths.map((path) => {
                    const [l1 = "", l2 = "", l3 = ""] = path;
                    return h(
                        "div",
                        { class: "flex flex-col gap-0.5" },
                        [
                            l1
                                ? h(
                                      "span",
                                      { class: "text-xs text-gray-500" },
                                      l1
                                  )
                                : null,
                            l2
                                ? h(
                                      "span",
                                      { class: "text-xs text-gray-500" },
                                      l2
                                  )
                                : null,
                            l3 ? h("span", { class: "font-medium" }, l3) : null
                        ].filter(Boolean)
                    );
                })
            );
        }
    },
    {
        header: "操作",
        cell: ({ row }) => {
            if (!canEdit.value) return h("span", { class: "text-default-400" }, "—");
            return h("div", { class: "flex items-center gap-2" }, [
                h(UButton, {
                    icon: "i-lucide-pencil",
                    label: "編輯",
                    color: "primary",
                    size: "xs",
                    onClick: () => handleEdit(row.original as ProductListItem)
                }),
                h(UButton, {
                    icon: "i-lucide-trash-2",
                    label: "刪除",
                    color: "error",
                    variant: "outline",
                    size: "xs",
                    onClick: () => handleDelete(row.original as ProductListItem)
                })
            ]);
        }
    }
];

const loadList = () => {
    fetchData(fetchParams.value);
};

const handleEdit = (item: ProductListItem) => {
    router.push(`/products/edit/${item.id}`);
};

const handleDelete = (item: ProductListItem) => {
    deleteTarget.value = item;
    deleteConfirmModalOpen.value = true;
};

const confirmDelete = async () => {
    if (!deleteTarget.value) return;
    deleteIsDisabled.value = true;
    await deleteProduct(deleteTarget.value, {
        onSuccess: async () => {
            await fetchData(fetchParams.value);
            await loadInitial();
        }
    });
    deleteConfirmModalOpen.value = false;
    deleteTarget.value = null;
    deleteIsDisabled.value = false;
};

/** 篩選款號或分類變更時重新取得列表並回到第一頁 */
watch([filterStylenum, filterCategoryId], () => {
    resetPage();
    fetchData(fetchParams.value);
});

const loadInitial = async () => {
    await fetchCategories();
    await fetchData({});
    const list = data.value || [];
    allStylenumOptions.value = [
        ...new Set(list.map((r) => r.style_num).filter(Boolean))
    ];
    if (filterStylenum.value?.trim() || filterCategoryId.value) {
        await fetchData(fetchParams.value);
    }
    // 表格內部以 pageIndex 0 初始化，需在資料載入後強制設為第 2 頁才會顯示正確區間
    await nextTick();
    tableRef?.value?.tableApi?.setPageIndex(INITIAL_PAGE_INDEX);
};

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
                        label="新增商品"
                        color="primary"
                        icon="i-lucide-plus"
                        :to="'/products/add'" />
                </template>
            </UDashboardNavbar>
            <UDashboardToolbar>
                <div class="flex items-center gap-3">
                    <USelectMenu
                        v-model="filterStylenum"
                        placeholder="篩選款號"
                        :items="filterStylenumOptions"
                        clear
                        class="w-48" />
                    <USelectMenu
                        :model-value="selectedFilterLevel1"
                        placeholder="第一層分類"
                        :items="filterLevel1Options"
                        value-attribute="value"
                        option-attribute="label"
                        clear
                        class="w-40"
                        @update:model-value="(v: any) => { filterCategoryLevel1 = (v?.value ?? v) ?? null; filterCategoryLevel2 = null; filterCategoryLevel3 = null; }" />
                    <USelectMenu
                        :model-value="selectedFilterLevel2"
                        placeholder="第二層分類"
                        :items="filterLevel2Options"
                        value-attribute="value"
                        option-attribute="label"
                        clear
                        class="w-40"
                        @update:model-value="(v: any) => { filterCategoryLevel2 = (v?.value ?? v) ?? null; filterCategoryLevel3 = null; }" />
                    <USelectMenu
                        :model-value="selectedFilterLevel3"
                        placeholder="第三層分類"
                        :items="filterLevel3Options"
                        value-attribute="value"
                        option-attribute="label"
                        clear
                        class="w-40"
                        @update:model-value="(v: any) => { filterCategoryLevel3 = (v?.value ?? v) ?? null; }" />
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

    <DeleteConfirmModal
        v-model:open="deleteConfirmModalOpen"
        title="確認刪除"
        :description="
            deleteTarget ? `確定要刪除「${deleteTarget.name_tw}」嗎？` : ''
        "
        :is-disabled="deleteIsDisabled"
        :on-confirm="confirmDelete" />
</template>
