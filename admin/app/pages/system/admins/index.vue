<script setup lang="ts">
definePageMeta({
    middleware: ["auth", "permission"],
    permission: "system.admins.view"
});

const title = "管理員設定";
useSeoMeta({
  title
});

import type { TableColumn } from "@nuxt/ui";
import { h, resolveComponent } from "vue";
// 參考 Addadmin.vue 的權限設定，轉換顯示文字
import { PERMISSION_LABEL_MAP } from "~/constants/permissions";
import { STATUS_LABEL_MAP } from "~/constants/system/status";
import { STATUS_ICON_MAP } from "~/constants/system/status_icon";

const UButton = resolveComponent("UButton");
const UIcon = resolveComponent("UIcon");

const router = useRouter();
const { isSuperAdmin } = usePermission();
const { data, loading, fetchData, deleteAdmin } = useUsers();

const deleteConfirmModalOpen = ref(false);
const deleteTarget = ref<{ id: string; name: string } | null>(null);
const columns: TableColumn<any>[] = [
    { accessorKey: "username", header: "帳號" },
    { accessorKey: "name", header: "姓名" },
    {
        accessorKey: "roles",
        header: "角色",
        cell: ({ row }) => {
            const roles = row.original.roles || [];
            if (roles.length === 0) {
                return h("span", { class: "text-gray-400" }, "無角色");
            }
            return h(
                "div",
                { class: "flex flex-wrap gap-1" },
                roles.map((role: any) =>
                    h(
                        "span",
                        {
                            class: "px-2 py-1 text-xs rounded-full bg-blue-100 text-blue-800"
                        },
                        role.label || role.name
                    )
                )
            );
        }
    },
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
            const buttons: ReturnType<typeof h>[] = [
                h(UButton, {
                    icon: "i-lucide-edit",
                    label: "編輯",
                    color: "primary",
                    size: "xs",
                    onClick: () => editAdmin(row.original)
                })
            ];
            if (isSuperAdmin()) {
                buttons.push(
                    h(UButton, {
                        icon: "i-lucide-trash",
                        label: "刪除",
                        color: "error",
                        variant: "ghost",
                        size: "xs",
                        onClick: () => handleDelete(row.original)
                    })
                );
            }
            return h("div", { class: "flex items-center gap-2" }, buttons);
        }
    }
];

const editAdmin = (admin: any) => {
    router.push(`/system/admins/edit/${admin.id}`);
};

const confirmDeleteAdmin = async () => {
    await deleteAdmin({
        id: deleteTarget.value?.id,
        onSuccess: () => fetchData()
    });
    deleteConfirmModalOpen.value = false;
    deleteTarget.value = null;
}

const handleDelete = async (data: any) => {
    deleteTarget.value = { id: data.id, name: data.name };
    deleteConfirmModalOpen.value = true;
}

onMounted(() => {
    fetchData();
});
</script>

<template>
    <UDashboardPanel id="admins">
        <template #header>
            <UDashboardNavbar
                :title="title"
                :ui="{ right: 'gap-3', title: 'text-primary' }">
                <template #leading>
                    <UDashboardSidebarCollapse />
                </template>
                <template #right>
                    <UButton
                        label="新增管理員"
                        color="primary"
                        icon="lucide:plus"
                        to="/system/admins/add" />
                </template>
            </UDashboardNavbar>
        </template>
        <template #body>
            <UTable
                :data="data"
                :columns="columns"
                :loading="loading"
                sticky />
        </template>
        <template #footer>
            <PageFooter />
        </template>
    </UDashboardPanel>
    <DeleteConfirmModal
        v-model:open="deleteConfirmModalOpen"
        title="確認刪除"
        :description="
            deleteTarget
                ? `確定要刪除「${deleteTarget.name}」嗎？此操作無法復原，「${deleteTarget.name}」將會被永久刪除。`
                : ''
        "
        :on-confirm="confirmDeleteAdmin" />
</template>
