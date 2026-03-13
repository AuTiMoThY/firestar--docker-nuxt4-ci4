<script setup lang="ts">
import { useSortable } from "@vueuse/integrations/useSortable";
import type { ProductListItem } from "~/composables/useAppProducts";
import type { NewProductItem } from "~/composables/useAppNewProducts";

definePageMeta({
    middleware: ["auth", "permission"]
});

const title = "最新商品管理";
useSeoMeta({
    title
});

const { hasPermission, isSuperAdmin } = usePermission();
const canEdit = computed(() => isSuperAdmin() || hasPermission("new-products.edit"));
const {
    loading,
    updateLoading,
    fetchList,
    updateList,
    SERIES_OPTIONS
} = useAppNewProducts();

const { data: productsData, loading: productsLoading, fetchData: fetchProducts } = useAppProducts();

const activeSeriesId = ref(1);
const list = ref<NewProductItem[]>([]);
const productOptions = ref<{ value: number; label: string }[]>([]);
const selectedProduct = ref<{ value: number; label: string } | undefined>(undefined);

const activeSeriesLabel = computed(
    () => SERIES_OPTIONS.find((o) => o.value === activeSeriesId.value)?.label ?? "男性系列"
);

const handleTabChange = (val: number) => {
    activeSeriesId.value = val;
    selectedProduct.value = undefined;
    loadList();
    loadProducts();
};

// 列表 useSortable（拖曳排序）
const listBodyRef = ref<HTMLElement | null>(null);
const listSortDirty = ref(false);
let listSortableStop: (() => void) | null = null;

function setupListSortable() {
    if (!listBodyRef.value) return;
    listSortableStop?.();
    const sortable = useSortable(listBodyRef, list, {
        handle: ".list-drag-handle",
        animation: 150,
        draggable: "tr",
        fallbackOnBody: true,
        swapThreshold: 0.65,
        onUpdate: async () => {
            const currentList = list.value || [];
            const rows = (Array.from(
                listBodyRef.value?.querySelectorAll("tr[data-product-id]") ?? []
            ) || []) as HTMLElement[];
            const idsAfterDom = rows
                .map((r) => r.dataset.productId)
                .filter(Boolean);
            const map = new Map(
                currentList
                    .filter((x) => x && x.product_id != null)
                    .map((x) => [String(x.product_id), x])
            );
            const newList = idsAfterDom
                .map((id) => map.get(String(id)))
                .filter(Boolean) as NewProductItem[];
            if (newList.length === 0 || newList.length !== map.size) {
                await loadList();
                await nextTick();
                setupListSortable();
                return;
            }
            list.value = newList.map((item, i) => ({ ...item, sort_order: i }));
            listSortDirty.value = true;
            await nextTick();
            setupListSortable();
        }
    } as Parameters<typeof useSortable>[2]);
    listSortableStop = sortable.stop;
}

const loadList = async () => {
    list.value = await fetchList(activeSeriesId.value);
    listSortDirty.value = false;
    selectedIds.value = new Set();
    await nextTick();
    if (list.value.length > 0) {
        setupListSortable();
    } else {
        listSortableStop?.();
        listSortableStop = null;
    }
};

const loadProducts = async () => {
    await fetchProducts();
    const items = (productsData.value || []) as ProductListItem[];
    productOptions.value = items.map((p) => ({
        value: p.id,
        label: `${p.style_num} - ${p.name_tw} - ${p.name_en}`
    }));
};

const addProduct = () => {
    const sel = selectedProduct.value;
    if (!sel || sel.value <= 0) return;
    const id = sel.value;
    if (list.value.some((x) => x.product_id === id)) return;
    const prod = (productsData.value || []).find((p: ProductListItem) => p.id === id) as ProductListItem | undefined;
    const parts = sel.label.split(" - ");
    list.value = [
        ...list.value,
        {
            id: 0,
            series_id: activeSeriesId.value,
            product_id: id,
            sort_order: list.value.length,
            style_num: parts[0] ?? "",
            name_tw: parts[1] ?? "",
            name_en: parts[2] ?? "",
            main_color_pic_url: prod?.main_color_pic_url ?? null
        }
    ];
    selectedProduct.value = undefined;
    listSortDirty.value = true;
};

const removeProduct = (idx: number) => {
    list.value = list.value.filter((_, i) => i !== idx);
    list.value.forEach((item, i) => {
        item.sort_order = i;
    });
    listSortDirty.value = true;
};

// 勾選／批次刪除
const selectedIds = ref<Set<number>>(new Set());

const selectedCount = computed(() => selectedIds.value.size);

const allSelected = computed(() => {
    const arr = list.value;
    if (arr.length === 0) return false;
    return arr.every((item) => selectedIds.value.has(item.product_id));
});

const someSelected = computed(() => selectedIds.value.size > 0 && selectedIds.value.size < list.value.length);

function setSelected(productId: number, checked: boolean) {
    const next = new Set(selectedIds.value);
    if (checked) next.add(productId);
    else next.delete(productId);
    selectedIds.value = next;
}

function toggleSelectAll() {
    if (allSelected.value) {
        selectedIds.value = new Set();
    } else {
        selectedIds.value = new Set(list.value.map((x) => x.product_id));
    }
}

function batchRemove() {
    if (selectedIds.value.size === 0) return;
    list.value = list.value.filter((item) => !selectedIds.value.has(item.product_id));
    list.value.forEach((item, i) => {
        item.sort_order = i;
    });
    selectedIds.value = new Set();
    listSortDirty.value = true;
}

watch(activeSeriesId, () => {
    selectedIds.value = new Set();
});

const handleSave = async () => {
    const productIds = list.value.map((x) => x.product_id);
    const ok = await updateList(activeSeriesId.value, productIds);
    if (ok) {
        listSortDirty.value = false;
        await loadList();
    }
};

watch(activeSeriesId, () => {
    loadList();
    loadProducts();
}, { immediate: true });

onMounted(async () => {
    await loadList();
    await loadProducts();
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
                        label="儲存"
                        color="success"
                        :icon="
                            updateLoading ? 'i-lucide-loader-circle' : 'i-lucide-save'
                        "
                        :loading="updateLoading"
                        :disabled="updateLoading"
                        @click="handleSave" />
                </template>
            </UDashboardNavbar>
        </template>
        <template #body>
            <div class="space-y-6">
                <UCard :ui="{ root: 'overflow-visible', header: 'bg-primary/10' }">
                    <template #header>
                        <h3 class="text-lg font-semibold">選擇系列</h3>
                    </template>
                    <div class="flex flex-wrap gap-2">
                        <UButton
                            v-for="opt in SERIES_OPTIONS"
                            :key="opt.value"
                            :label="opt.label"
                            :color="activeSeriesId === opt.value ? 'primary' : 'neutral'"
                            :variant="activeSeriesId === opt.value ? 'solid' : 'outline'"
                            @click="handleTabChange(opt.value)" />
                    </div>
                </UCard>

                <UCard :ui="{ root: 'overflow-visible', header: 'bg-primary/10' }">
                    <template #header>
                        <h3 class="text-lg font-semibold">
                            {{ activeSeriesLabel }} - 加入本期商品
                        </h3>
                    </template>
                    <div class="flex flex-wrap items-end gap-3">
                        <UFormField v-if="canEdit" label="選擇商品" class="min-w-80">
                            <USelectMenu
                                v-model="selectedProduct"
                                :items="productOptions"
                                value-attribute="value"
                                option-attribute="label"
                                placeholder="請選擇商品（可依款號查詢）"
                                class="w-full" />
                        </UFormField>
                        <UButton
                            v-if="canEdit"
                            label="加入"
                            color="primary"
                            icon="i-lucide-plus"
                            :disabled="!selectedProduct"
                            @click="addProduct" />
                    </div>
                </UCard>

                <UCard :ui="{ root: 'overflow-visible', header: 'bg-primary/10' }">
                    <template #header>
                        <div class="flex items-center justify-between flex-wrap gap-2">
                            <h3 class="text-lg font-semibold">
                                {{ activeSeriesLabel }} - 已選商品
                            </h3>
                            <div v-if="canEdit" class="flex items-center gap-2">
                                <UButton
                                    v-if="selectedCount > 0"
                                    label="批次刪除"
                                    color="error"
                                    size="xs"
                                    icon="i-lucide-trash-2"
                                    :disabled="updateLoading"
                                    @click="batchRemove" />
                                <UButton
                                    v-if="listSortDirty"
                                    label="更新排序"
                                    color="success"
                                    size="xs"
                                    icon="i-lucide-save"
                                    :loading="updateLoading"
                                    :disabled="updateLoading"
                                    @click="handleSave" />
                            </div>
                        </div>
                    </template>
                    <PageLoading v-if="loading" />
                    <div v-else-if="list.length === 0" class="py-12 text-center text-default-500">
                        尚無商品，請從上方加入
                    </div>
                    <div v-else class="overflow-x-auto">
                        <table class="w-full text-left">
                            <thead>
                                <tr class="border-b border-default">
                                    <th v-if="canEdit" class="py-3 px-2 w-10 text-center">
                                        <UCheckbox
                                            :model-value="allSelected"
                                            :indeterminate="someSelected"
                                            aria-label="全選"
                                            @update:model-value="toggleSelectAll" />
                                    </th>
                                    <th v-if="canEdit" class="py-3 px-2 w-10 text-center" />
                                    <th class="py-3 px-2 w-12 text-center">序號</th>
                                    <th class="py-3 px-2 w-20 text-center">圖片</th>
                                    <th class="py-3 px-2">款號</th>
                                    <th class="py-3 px-2">名稱</th>
                                    <th v-if="canEdit" class="py-3 px-2 w-24 text-center">操作</th>
                                </tr>
                            </thead>
                            <tbody ref="listBodyRef">
                                <tr
                                    v-for="(item, idx) in list"
                                    :key="item.product_id"
                                    :data-product-id="item.product_id"
                                    class="border-b border-default hover:bg-default-50">
                                    <td v-if="canEdit" class="py-2 px-2 text-center">
                                        <UCheckbox
                                            :model-value="selectedIds.has(item.product_id)"
                                            aria-label="勾選"
                                            @update:model-value="(v: boolean | 'indeterminate') => setSelected(item.product_id, v === true)" />
                                    </td>
                                    <td v-if="canEdit" class="py-2 px-2">
                                        <span
                                            class="list-drag-handle inline-flex cursor-grab touch-none text-default-400 hover:text-default-600 active:cursor-grabbing"
                                            aria-label="拖曳以調整順序">
                                            <UIcon
                                                name="i-lucide-grip-vertical"
                                                class="h-4 w-4" />
                                        </span>
                                    </td>
                                    <td class="py-2 px-2 text-center">
                                        {{ idx + 1 }}
                                    </td>
                                    <td class="py-2 px-2 text-center">
                                        <img
                                            v-if="item.main_color_pic_url"
                                            :src="item.main_color_pic_url"
                                            alt=""
                                            class="h-12 w-12 rounded object-cover inline-block" />
                                        <span v-else class="text-gray-400">—</span>
                                    </td>
                                    <td class="py-2 px-2">
                                        {{ item.style_num }}
                                    </td>
                                    <td class="py-2 px-2">
                                        <div class="flex flex-col">
                                            <span class="font-medium">{{ item.name_tw }}</span>
                                            <span class="text-sm text-default-500">{{ item.name_en }}</span>
                                        </div>
                                    </td>
                                    <td v-if="canEdit" class="py-2 px-2 text-center">
                                        <UButton
                                            icon="i-lucide-trash-2"
                                            color="error"
                                            variant="outline"
                                            size="xs"
                                            label="刪除"
                                            @click="removeProduct(idx)" />
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </UCard>
            </div>
        </template>
    </PageMain>
</template>
