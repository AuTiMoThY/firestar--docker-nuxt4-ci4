<script setup lang="ts">
import type { TableColumn } from "@nuxt/ui";
import { STATUS_LABEL_MAP } from "~/constants/system/status";
import { STATUS_ICON_MAP } from "~/constants/system/status_icon";

definePageMeta({
    middleware: ["auth", "permission"],
    permission: "system.roles.view"
});

const title = "角色設定";
useSeoMeta({
    title
});

const UButton = resolveComponent("UButton");
const UIcon = resolveComponent("UIcon");
const deleteConfirmModalOpen = ref(false);
const deleteTarget = ref<{ id: number | string; label: string } | null>(null);
const { data, loading, fetchData, deleteRole } = useRole();
const { data: permissionData, fetchData: fetchPermissions } =
    usePermissionData();
const addRoleModalOpen = ref(false);
const editRoleModalOpen = ref(false);
const editData = ref<any>(null);

const columns: TableColumn<any>[] = [
    { accessorKey: "label", header: "角色名稱" },
    { accessorKey: "name", header: "角色代碼" },
    {
        accessorKey: "status",
        header: "狀態",
        cell: ({ row }) => {
            const status = String(row.original.status);
            const label = STATUS_LABEL_MAP[status] ?? status;
            const icon = STATUS_ICON_MAP[status] ?? "i-lucide-help-circle";

            return h("div", { class: "flex items-center gap-2" }, [
                h(UIcon, {
                    name: icon,
                    class: status === "1" ? "text-emerald-500" : "text-rose-500"
                }),
                h("span", label)
            ]);
        }
    },
    {
        header: "操作",
        cell: ({ row }) => {
            return h("div", { class: "flex items-center gap-2" }, [
                h(UButton, {
                    icon: "i-lucide-edit",
                    label: "編輯",
                    color: "primary",
                    size: "xs",
                    to: `/system/roles/edit/${row.original.id}`
                }),
                h(UButton, {
                    icon: "i-lucide-trash",
                    label: "刪除",
                    color: "error",
                    variant: "ghost",
                    size: "xs",
                    onClick: () => handleDelete(row.original)
                })
            ]);
        }
    }
];

const handleDelete = async (data: any) => {
    deleteTarget.value = { id: Number(data.id), label: data.label };
    deleteConfirmModalOpen.value = true;
};
const confirmDelete = async () => {
    await deleteRole(deleteTarget.value?.id as number, {
        onSuccess: () => fetchData()
    });
    deleteConfirmModalOpen.value = false;
    deleteTarget.value = null;
};

onMounted(async () => {
    await fetchData();
    await fetchPermissions();

    console.log("data", data.value);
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
                        label="新增角色"
                        color="primary"
                        icon="lucide:plus"
                        to="/system/roles/add" />
                </template>
            </UDashboardNavbar>
        </template>
        <template #body>
            <UTable :data="data" :columns="columns" :loading="loading" sticky />
        </template>
        <template #footer>
            <PageFooter />
        </template>
    </PageMain>

    <DeleteConfirmModal
        v-model:open="deleteConfirmModalOpen"
        title="確認刪除"
        :description="
            deleteTarget
                ? `確定要刪除「${deleteTarget.label}」嗎？此操作無法復原，「${deleteTarget.label}」將會被永久刪除。`
                : ''
        "
        :on-confirm="confirmDelete" />
</template>
