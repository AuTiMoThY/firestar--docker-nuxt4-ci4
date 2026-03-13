<script setup lang="ts">
import type { TableColumn } from "@nuxt/ui";
import { h, resolveComponent, ref, watch } from "vue";
import { STATUS_LABEL_MAP } from "~/constants/system/status";
import { STATUS_ICON_MAP } from "~/constants/system/status_icon";

// 接收 structureId 和 url 作為 prop
const props = defineProps<{
    structureId?: number | null;
    url?: string | null;
}>();

const UButton = resolveComponent("UButton");
const UIcon = resolveComponent("UIcon");
const NuxtImg = resolveComponent("NuxtImg");
const UChip = resolveComponent("UChip");
const permissionGuard = resolveComponent("PermissionGuard");
const { data, loading, fetchData, deleteCase } = useAppCase();
const { getUnprocessedCount: getUnprocessedCaseMsgCount } = useAppCaseMsg();

// 存儲每個建案的未處理表單數量 (key: case_id, value: count)
const unprocessedCountsMap = ref<Map<number, number>>(new Map());
const route = useRoute();
const { resolvePath } = useStructureResolver();
const currentPath = route.path;
const pathInfo = resolvePath(currentPath);
const basePath = pathInfo.structure?.url || "/";

const deleteConfirmModalOpen = ref(false);
const deleteTarget = ref<{ id: string; title: string } | null>(null);
const columns: TableColumn<any>[] = [
    {
        accessorKey: "cover",
        header: "封面圖",
        cell: ({ row }) => {
            const cover = row.original.cover;
            return h(NuxtImg, {
                src: cover,
                alt: "封面圖",
                class: "w-25 aspect-square object-cover"
            });
        }
    },
    { accessorKey: "year", header: "年份" },
    { accessorKey: "title", header: "標題" },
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
            const buttons: any[] = [];

            // 如果建案啟用預約賞屋功能，加入「預約賞屋」按鈕（顯示在最前面）
            if (row.original.is_msg === 1) {
                const caseId = row.original.id;
                const unprocessedCount = unprocessedCountsMap.value.get(caseId) || 0;

                buttons.push(
                    h(
                        UChip,
                        {
                            color: "error",
                            text: unprocessedCount > 0 ? unprocessedCount.toString() : "0",
                            ui: {
                                base: "h-[16px] min-w-[16px] text-[12px]"
                            }
                        },
                        () => [
                            h(UButton, {
                                icon: "i-lucide-calendar",
                                label: "預約賞屋",
                                color: "success",
                                size: "xs",
                                to: `${basePath}/case_msg/${caseId}`
                            })
                        ]
                    )
                );
            }

            // 加入其他操作按鈕
            buttons.push(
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
                            to: `${basePath}/view/${row.original.id}`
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
                            to: `${basePath}/edit/${row.original.id}`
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
            );

            return h("div", { class: "flex items-center gap-2" }, buttons);
        }
    }
];

// 取得所有啟用預約賞屋功能的建案的未處理表單數量
const fetchAllUnprocessedCounts = async () => {
    if (!data.value || data.value.length === 0) return;

    // 找出所有啟用預約賞屋功能的建案
    const casesWithMsg = data.value.filter((caseItem: any) => caseItem.is_msg === 1);

    // 批量獲取每個建案的未處理數量
    const promises = casesWithMsg.map(async (caseItem: any) => {
        const caseId = caseItem.id;
        try {
            const count = await getUnprocessedCaseMsgCount({
                case_id: caseId,
                structure_id: props.structureId ?? null
            });
            return { caseId, count };
        } catch (error) {
            console.error(`Failed to fetch count for case ${caseId}:`, error);
            return { caseId, count: 0 };
        }
    });

    const results = await Promise.all(promises);
    
    // 更新 Map
    results.forEach(({ caseId, count }) => {
        unprocessedCountsMap.value.set(caseId, count);
    });
};

const handleDelete = async (data: any) => {
    deleteTarget.value = { id: data.id, title: data.title };
    deleteConfirmModalOpen.value = true;
};

const confirmDelete = async () => {
    const id = deleteTarget.value?.id as number | string;
    if (!id) return;
    await deleteCase(id, {
        onSuccess: () => fetchData(props.structureId ?? null)
    });
    deleteConfirmModalOpen.value = false;
    deleteTarget.value = null;
};

// 定時器 ID（用於清除定時器）
let countIntervalId: ReturnType<typeof setInterval> | null = null;

// 監聽數據變化，當數據載入完成後獲取未處理數量
watch(
    () => data.value,
    async (newData) => {
        if (newData && newData.length > 0) {
            await fetchAllUnprocessedCounts();
        }
    },
    { immediate: true }
);

onMounted(() => {
    fetchData(props.structureId ?? null);

    // 每 10 秒更新一次未處理表單數量
    countIntervalId = setInterval(() => {
        fetchAllUnprocessedCounts();
    }, 10000);
});

// 組件卸載時清除定時器
onUnmounted(() => {
    if (countIntervalId) {
        clearInterval(countIntervalId);
        countIntervalId = null;
    }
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
                ? `確定要刪除「${deleteTarget.title}」嗎？`
                : ''
        "
        :on-confirm="confirmDelete" />
</template>
