<script setup lang="ts">
import type { TableColumn } from "@nuxt/ui";
import { h, resolveComponent } from "vue";

import { STATUS_LABEL_MAP } from "~/constants/system/status";
import { STATUS_ICON_MAP } from "~/constants/system/status_icon";

// 接收 structureId 和 url 作為 prop
const props = defineProps<{
    structureId?: number | null;
    url?: string | null;
}>();


const route = useRoute();
const { resolvePath } = useStructureResolver();
const currentPath = route.path;
const pathInfo = resolvePath(currentPath);
const basePath = pathInfo.structure?.url || "/video";
const UButton = resolveComponent("UButton");
const UIcon = resolveComponent("UIcon");
const permissionGuard = resolveComponent("PermissionGuard");
const { data, loading, fetchData, deleteVideo } = useAppVideo();

const columns: TableColumn<any>[] = [
    { accessorKey: "title", header: "標題" },
    { accessorKey: "text", header: "說明文字" },
    { accessorKey: "url", header: "影片連結" },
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
        accessorKey: "action",
        header: "操作",
        cell: ({ row }) => {
            return h("div", { class: "flex items-center gap-2" }, [
                h(
                    permissionGuard,
                    {
                        permission: `${props.url}.view`
                    },
                    () => [
                        h(UButton, {
                            icon: "i-lucide-eye",
                            label: "查看",
                            color: "primary",
                            size: "xs",
                            to: props.structureId
                                ? `${basePath}/view/${row.original.id}`
                                : `/history/view/${row.original.id}`
                        })
                    ]
                ),
                h(
                    permissionGuard,
                    {
                        permission: `${props.url}.edit`
                    },
                    () => [
                        h(UButton, {
                            icon: "i-lucide-edit",
                            label: "編輯",
                            color: "primary",
                            size: "xs",
                            to: props.structureId
                                ? `${basePath}/edit/${row.original.id}`
                                : `/history/edit/${row.original.id}`
                        })
                    ]
                ),
                h(
                    permissionGuard,
                    {
                        permission: `${props.url}.delete`
                    },
                    () => [
                        h(UButton, {
                            icon: "i-lucide-trash",
                            label: "刪除",
                            color: "error",
                            variant: "ghost",
                            size: "xs",
                            onClick: () => handleDelete(row.original)
                        })
                    ]
                )
            ]);
        }
    }
];

const deleteConfirmModalOpen = ref(false);
const deleteTarget = ref<{ id: number | string; year: string } | null>(null);

const handleDelete = async (data: any) => {
    deleteTarget.value = { id: data.id, year: data.year };
    deleteConfirmModalOpen.value = true;
};

const confirmDelete = async () => {
    const id = deleteTarget.value?.id as number | string;
    if (!id) return;
    await deleteVideo(id, {
        onSuccess: () => fetchData({ structure_id: props.structureId ?? null })
    });
    deleteConfirmModalOpen.value = false;
    deleteTarget.value = null;
};

onMounted(async () => {
    await fetchData({ structure_id: props.structureId ?? null });
    console.log("data", data.value);
});

// 暴露方法和狀態給父組件使用（用於 header 按鈕）
defineExpose({
    loading
});
</script>
<template>
    <div>
        <DataTable :data="data" :columns="columns" :loading="loading" />
    </div>
    <DeleteConfirmModal
        v-model:open="deleteConfirmModalOpen"
        title="確認刪除"
        :description="
            deleteTarget
                ? `確定要刪除「${deleteTarget.year}」嗎？`
                : ''
        "
        :on-confirm="confirmDelete" />
</template>