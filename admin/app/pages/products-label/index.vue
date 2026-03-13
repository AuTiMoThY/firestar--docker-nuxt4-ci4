<script setup lang="ts">
import type { TableColumn } from "@nuxt/ui";
import { h, resolveComponent } from "vue";
import ProductsLabelModal from "~/components/App/ProductsLabel/ProductsLabelModal.vue";
import type { ProductsLabelItem } from "~/composables/useAppProductsLabel";

definePageMeta({
    middleware: ["auth", "permission"]
});

const title = "商品標示管理";
useSeoMeta({
    title
});

const UButton = resolveComponent("UButton");
const { hasPermission, isSuperAdmin } = usePermission();
const canEdit = computed(() => isSuperAdmin() || hasPermission("products-label.edit"));
const { data, loading, fetchData, deleteItem } = useAppProductsLabel();

const addModalOpen = ref(false);
const editModalOpen = ref(false);
const deleteConfirmModalOpen = ref(false);
const deleteIsDisabled = ref(false);
const currentEditItem = ref<ProductsLabelItem | null>(null);
const deleteTarget = ref<ProductsLabelItem | null>(null);

const {
    page,
    pageSize,
    pageSizeOptions,
    selectedPageSize,
    totalItems,
    paginatedData,
    rangeText,
    resetPage
} = usePagination(data);

const columns: TableColumn<ProductsLabelItem>[] = [
    { accessorKey: "id", header: "編號" },
    { accessorKey: "name", header: "名稱" },
    {
        accessorKey: "pic",
        header: "圖片",
        cell: ({ row }) => {
            const picUrl = (row.original as ProductsLabelItem).pic_url;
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
                    onClick: () => handleEdit(row.original as ProductsLabelItem)
                }),
                h(UButton, {
                    icon: "i-lucide-trash-2",
                    label: "刪除",
                    color: "error",
                    variant: "outline",
                    size: "xs",
                    onClick: () =>
                        handleDelete(row.original as ProductsLabelItem)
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

const handleEdit = (item: ProductsLabelItem) => {
    currentEditItem.value = item;
    editModalOpen.value = true;
};

const handleDelete = (item: ProductsLabelItem) => {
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
                        label="加入標示"
                        color="primary"
                        icon="i-lucide-plus"
                        @click="addModalOpen = true" />
                </template>
            </UDashboardNavbar>
        </template>
        <template #body>
            <UTable
                :data="paginatedData"
                :columns="columns"
                :loading="loading"
                sticky />

            <PaginationBar
                v-model:page="page"
                v-model:selected-page-size="selectedPageSize"
                :total-items="totalItems"
                :page-size="pageSize"
                :page-size-options="pageSizeOptions"
                :range-text="rangeText"
                :reset-page="resetPage" />
        </template>
    </PageMain>

    <ProductsLabelModal
        v-model:open="addModalOpen"
        mode="add"
        @added="handleAddSuccess" />

    <ProductsLabelModal
        v-model:open="editModalOpen"
        mode="edit"
        :item="currentEditItem"
        @updated="handleEditSuccess" />

    <DeleteConfirmModal
        v-model:open="deleteConfirmModalOpen"
        title="確認刪除"
        :description="
            deleteTarget
                ? `確定要刪除「${deleteTarget.name}」嗎？`
                : ''
        "
        :is-disabled="deleteIsDisabled"
        :on-confirm="confirmDelete" />
</template>
