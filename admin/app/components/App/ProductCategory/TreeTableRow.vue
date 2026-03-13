<script setup lang="ts">
import { ref, computed, watch, shallowRef, nextTick } from "vue";
import { useSortable } from "@vueuse/integrations/useSortable";
import ProductCategoryTreeTableRow from "./TreeTableRow.vue";

const props = withDefaults(
    defineProps<{
        level: any;
        depth?: number;
        isExpanded?: boolean;
        mobileOnly?: boolean;
        desktopOnly?: boolean;
        canEdit?: boolean;
        onEdit?: (level: any) => void;
        onAddSub?: (level: any) => void;
        onDelete?: (level: any) => void;
        onUpdateSortOrder?: (list: any[]) => Promise<void>;
    }>(),
    { mobileOnly: false, desktopOnly: false, canEdit: true }
);

const emit = defineEmits<{ (e: "refresh"): void; (e: "sort-completed"): void }>();

const isExpanded = ref(props.isExpanded ?? true);
const currentDepth = props.depth ?? 0;
const indentWidth = 24;
const childrenBodyRef = ref<HTMLElement | null>(null);
const childrenData = shallowRef<any[]>([]);

const hasChildren = computed(() => props.level?.children && props.level.children.length > 0);

const toggleExpand = () => {
    if (hasChildren.value) isExpanded.value = !isExpanded.value;
};

watch(
    () => props.level?.children,
    (newChildren) => {
        childrenData.value = Array.isArray(newChildren) ? [...newChildren].filter(Boolean) : [];
    },
    { immediate: true, deep: true }
);

const setupChildrenSortable = () => {
    if (!hasChildren.value || !isExpanded.value || !childrenBodyRef.value) return;
    const depth = currentDepth + 1;
    useSortable(childrenBodyRef, childrenData, {
        handle: `tr[data-depth="${depth}"] .drag-handle`,
        animation: 150,
        draggable: `tr[data-depth="${depth}"]`,
        fallbackOnBody: true,
        swapThreshold: 0.65,
        onUpdate: async () => {
            const list = childrenData.value || [];
            const rows = (Array.from(childrenBodyRef.value?.querySelectorAll(`tr[data-depth="${depth}"]`) ?? []) || []) as HTMLElement[];
            const idsAfterDom = rows.map((r) => r.dataset.levelId).filter(Boolean);
            const map = new Map(list.filter((x) => x?.id != null).map((x) => [String(x.id), x]));
            const newList = idsAfterDom.map((id) => map.get(String(id))).filter(Boolean);
            if (newList.length && newList.length === map.size) {
                childrenData.value = [...newList];
                if (props.level) props.level.children = [...newList];
            } else {
                emit("refresh");
                return;
            }
            await nextTick();
            if (hasChildren.value && isExpanded.value) setupChildrenSortable();
            emit("sort-completed");
        }
    });
};

watch([isExpanded, hasChildren, childrenData], async () => {
    if (hasChildren.value && isExpanded.value) {
        await nextTick();
        setupChildrenSortable();
    }
}, { immediate: true });
</script>

<template>
    <!-- 手機版 -->
    <template v-if="!desktopOnly">
        <div
            class="block md:hidden bg-white dark:bg-gray-900 rounded-lg border border-default shadow-sm mb-3"
            :data-depth="currentDepth"
            :data-level-id="level?.id"
            :style="{ marginLeft: `${currentDepth * 16}px` }">
            <div class="p-4 space-y-3">
                <div class="flex items-center gap-2">
                    <UIcon v-if="canEdit" name="i-lucide-grip-vertical" :data-depth="currentDepth" class="w-4 h-4 text-gray-500 drag-handle cursor-grab shrink-0" />
                    <span v-else class="w-4 shrink-0" />
                    <button
                        v-if="hasChildren"
                        type="button"
                        @click="toggleExpand"
                        class="flex items-center justify-center w-5 h-5 rounded hover:bg-gray-200 dark:hover:bg-gray-700 shrink-0">
                        <UIcon :name="isExpanded ? 'i-lucide-chevron-down' : 'i-lucide-chevron-right'" class="w-4 h-4" />
                    </button>
                    <span v-else class="w-5 shrink-0" />
                    <span class="font-medium flex-1">{{ level?.label }}</span>
                </div>
                <div v-if="canEdit" class="flex flex-wrap gap-2 pt-2 border-t border-default">
                    <UButton icon="i-lucide-edit" label="編輯" color="primary" size="xs" variant="outline" @click="onEdit?.(level)" />
                    <UButton icon="i-lucide-plus" label="子類別" color="primary" size="xs" variant="outline" @click="onAddSub?.(level)" />
                    <UButton icon="i-lucide-trash" label="刪除" color="error" variant="ghost" size="xs" @click="onDelete?.(level)" />
                </div>
            </div>
        </div>
        <template v-if="hasChildren && isExpanded && !desktopOnly">
            <div class="block md:hidden">
                <ProductCategoryTreeTableRow
                    v-for="child in childrenData"
                    :key="child.id"
                    :level="child"
                    :depth="currentDepth + 1"
                    mobile-only
                    :can-edit="canEdit"
                    :on-edit="onEdit"
                    :on-add-sub="onAddSub"
                    :on-update-sort-order="onUpdateSortOrder"
                    :on-delete="onDelete"
                    @refresh="emit('refresh')"
                    @sort-completed="emit('sort-completed')" />
            </div>
        </template>
    </template>

    <!-- 桌面版 -->
    <template v-if="!mobileOnly">
        <tr class="hidden md:table-row hover:bg-gray-50 dark:hover:bg-gray-800/50" :data-depth="currentDepth" :data-level-id="level?.id">
            <td class="py-2 px-4 border-b border-default">
                <div class="flex items-center gap-2" :style="{ paddingLeft: `${currentDepth * indentWidth}px` }">
                    <UIcon v-if="canEdit" name="i-lucide-grip-vertical" :data-depth="currentDepth" class="w-4 h-4 text-gray-500 drag-handle cursor-grab" />
                    <span v-else class="w-4" />
                    <button
                        v-if="hasChildren"
                        type="button"
                        @click="toggleExpand"
                        class="flex items-center justify-center w-5 h-5 rounded hover:bg-gray-200 dark:hover:bg-gray-700">
                        <UIcon :name="isExpanded ? 'i-lucide-chevron-down' : 'i-lucide-chevron-right'" class="w-4 h-4" />
                    </button>
                    <span v-else class="w-5" />
                    <span class="font-medium">{{ level?.label }}</span>
                </div>
            </td>
            <td class="py-2 px-4 border-b border-default">
                <div v-if="canEdit" class="flex items-center gap-2">
                    <UButton icon="i-lucide-edit" label="編輯" color="primary" size="xs" @click="onEdit?.(level)" />
                    <UButton icon="i-lucide-plus" label="加入子類別" color="primary" size="xs" @click="onAddSub?.(level)" />
                    <UButton icon="i-lucide-trash" label="刪除" color="error" variant="ghost" size="xs" @click="onDelete?.(level)" />
                </div>
                <span v-else class="text-default-400">—</span>
            </td>
        </tr>
        <template v-if="hasChildren && isExpanded && !mobileOnly">
            <tbody ref="childrenBodyRef" style="display: contents">
                <ProductCategoryTreeTableRow
                    v-for="child in childrenData"
                    :key="child.id"
                    :level="child"
                    :depth="currentDepth + 1"
                    desktop-only
                    :can-edit="canEdit"
                    :on-edit="onEdit"
                    :on-add-sub="onAddSub"
                    :on-update-sort-order="onUpdateSortOrder"
                    :on-delete="onDelete"
                    @refresh="emit('refresh')"
                    @sort-completed="emit('sort-completed')" />
            </tbody>
        </template>
    </template>
</template>
