<script setup lang="ts">
import type { TableColumn } from "@nuxt/ui";
import { h, resolveComponent } from "vue";

// 接收 structureId、url 和 caseId 作為 prop
const props = defineProps<{
    structureId?: number | null;
    url?: string | null;
    caseId?: number | null;
}>();

const route = useRoute();
const { resolvePath } = useStructureResolver();
const { getBasePath } = useBasePath();

// 從路徑中移除 /case_msg/[id] 部分，取得建案模組的基礤路徑
// 例如：/new-case/case_msg/1 -> /new-case
const caseMsgBasePath = computed(() => {
    const path = route.path || "";
    // 移除 /case_msg/[id] 或 /case_msg/edit/[id] 或 /case_msg/view/[id] 部分
    const match = path.match(/^(.+)\/case_msg(\/edit|\/view)?\/\d+$/);
    if (match && match[1]) {
        return match[1];
    }
    // 如果沒有匹配，嘗試移除 /case_msg 部分
    if (path.includes('/case_msg')) {
        return path.replace(/\/case_msg.*$/, '');
    }
    return path;
});

// 使用建案模組的基礎路徑來解析結構資訊
const pathInfo = computed(() => {
    return resolvePath(caseMsgBasePath.value);
});

// basePath 應該是建案模組的 URL，加上 /case_msg 前綴
const basePath = computed(() => {
    const structureUrl = pathInfo.value.structure?.url;
    if (structureUrl) {
        // 確保 URL 以 / 開頭
        const url = structureUrl.startsWith('/') ? structureUrl : `/${structureUrl}`;
        return `${url}/case_msg`;
    }
    return "/case_msg";
});
console.log("basePath", basePath.value);
const UCheckbox = resolveComponent("UCheckbox");
const UButton = resolveComponent("UButton");
const UBadge = resolveComponent("UBadge");
const permissionGuard = resolveComponent("PermissionGuard");
const { hasPermission, isSuperAdmin } = usePermission();
const { data, loading, fetchData, updateStatus, deleteCaseMsg } =
    useAppCaseMsg();

const columns: TableColumn<any>[] = [
    { accessorKey: "name", header: "姓名" },
    { accessorKey: "email", header: "信箱" },
    { accessorKey: "phone", header: "電話" },
    {
        accessorKey: "status",
        header: "處理狀態",
        cell: ({ row }) => {
            const statusValue = Number(row.original.status) === 1;
            const statusLabel = statusValue ? "已處理" : "未處理";

            // 檢查是否有編輯權限
            const canEdit = props.url
                ? isSuperAdmin() || hasPermission(`${props.url}.edit`)
                : false;

            // 有權限時顯示可編輯的 checkbox
            if (canEdit) {
                return h(UCheckbox, {
                    label: statusLabel,
                    modelValue: statusValue,
                    "onUpdate:modelValue": async (value: boolean) => {
                        const oldStatus = row.original.status;
                        const newStatus = value ? 1 : 0;

                        // 樂觀更新：先更新本地狀態
                        row.original.status = newStatus;

                        // 調用 API 更新狀態
                        const result = await updateStatus(
                            row.original.id,
                            newStatus
                        );

                        // 如果更新失敗，回滾狀態
                        if (!result.success) {
                            row.original.status = oldStatus;
                        }
                    }
                });
            }

            // 沒有權限時顯示只讀的狀態標籤
            return h(UBadge, {
                color: statusValue ? "success" : "warning",
                variant: "soft",
                label: statusLabel
            });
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
                            to: `${basePath.value}/view/${row.original.id}`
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
                            to: `${basePath.value}/edit/${row.original.id}`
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
const deleteTarget = ref<{ id: number | string; name: string } | null>(null);

const handleDelete = async (data: any) => {
    deleteTarget.value = { id: data.id, name: data.name };
    deleteConfirmModalOpen.value = true;
};

const confirmDelete = async () => {
    const id = deleteTarget.value?.id as number | string;
    if (!id) return;
    await deleteCaseMsg(id, {
        onSuccess: () => fetchData({ 
            case_id: props.caseId ?? null,
            structure_id: props.structureId ?? null 
        })
    });
    deleteConfirmModalOpen.value = false;
    deleteTarget.value = null;
};

onMounted(async () => {
    await fetchData({ 
        case_id: props.caseId ?? null,
        structure_id: props.structureId ?? null 
    });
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
                ? `確定要刪除「${deleteTarget.name}」嗎？`
                : ''
        "
        :on-confirm="confirmDelete" />
</template>

