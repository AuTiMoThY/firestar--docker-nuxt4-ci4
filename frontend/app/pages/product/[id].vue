<script setup lang="ts">
import { Fancybox } from "@fancyapps/ui/dist/fancybox/";
import "@fancyapps/ui/dist/fancybox/fancybox.css";
import type { ProductCategoryNode } from "~/composables/useProductsCategoryTree";
import type { ProductColorItem, ProductDetailItem } from "~/composables/useProductDetail";

const route = useRoute();

const productId = computed(() => {
    const p = route.params.id;
    const raw = Array.isArray(p) ? p[0] : p;
    if (raw == null || raw === "") return null;
    const n = Number(raw);
    return Number.isNaN(n) ? null : n;
});

const { product, loading: productLoading } = useProductDetail(productId);
const { data: categoryTree } = useProductsCategoryTree();

/** 系列 ID 對應 slug 與標題 */
const SERIES_META: Record<number, { label: string; slug: string }> = {
    1: { label: "男性系列", slug: "men" },
    2: { label: "女性系列", slug: "women" },
    3: { label: "高爾夫系列", slug: "golf" }
};

/** 當前選中的顏色（點擊縮圖或色塊時更新主圖與款號顯示） */
const selectedColor = ref<ProductColorItem | null>(null);

/** 顏色列表（來自 API color_arr） */
const colorList = computed(() => {
    const p = product.value;
    if (!p?.color_arr?.length) return [];
    return p.color_arr;
});

/** 主圖 URL：有選中顏色用該顏色圖，否則用 API 的 main_color_pic_url */
const mainImageUrl = computed(() => {
    if (selectedColor.value?.color_pic_url) return selectedColor.value.color_pic_url;
    return product.value?.main_color_pic_url ?? "";
});

/** 初始化或 product 變更時，將 selectedColor 設為 main_color 對應的項目或第一筆 */
watch(
    product,
    (p) => {
        const list = p?.color_arr;
        if (!list?.length) {
            selectedColor.value = null;
            return;
        }
        const mainId = p?.main_color;
        const match =
            mainId != null
                ? list.find((c) => Number(c.color_id) === Number(mainId))
                : null;
        selectedColor.value = match ?? list[0] ?? null;
    },
    { immediate: true }
);

/** 是否為當前選中的顏色（用於縮圖/色塊 active 樣式） */
function isSelectedColor(item: ProductColorItem) {
    if (!selectedColor.value) return false;
    return Number(selectedColor.value.color_id) === Number(item.color_id);
}

function selectColor(item: ProductColorItem) {
    selectedColor.value = item;
}

/** 將樹攤平為 id -> 節點（用於依 parent_id 往上找父層） */
function flattenTreeToMap(
    nodes: ProductCategoryNode[] | undefined,
    map: Map<string, ProductCategoryNode>
): void {
    if (!nodes?.length) return;
    for (const node of nodes) {
        if (node?.id != null) {
            map.set(String(node.id), node);
        }
        flattenTreeToMap(node.children, map);
    }
}

/** 從根節點到指定節點的路徑（依 parent_id 往上找父層） */
function getPathFromRoot(
    nodeId: number | string,
    tree: ProductCategoryNode[] | null
): ProductCategoryNode[] {
    if (!tree?.length) return [];
    const map = new Map<string, ProductCategoryNode>();
    flattenTreeToMap(tree, map);
    const idStr = String(nodeId);
    const node = map.get(idStr);
    if (!node) return [];
    const path: ProductCategoryNode[] = [];
    let current: ProductCategoryNode | undefined = node;
    while (current) {
        path.unshift(current);
        const parentId = current.parent_id;
        if (parentId == null) break;
        current = map.get(String(parentId));
    }
    return path;
}

/** 從商品 category_id 與分類樹推導系列 ID（根節點 id，對應 SERIES_META） */
function getSeriesIdFromProduct(
    p: ProductDetailItem | null,
    tree: ProductCategoryNode[] | null
): number | null {
    if (!p?.category_id || !tree?.length) return null;
    const firstId = String(p.category_id).split(",")[0]?.trim();
    if (!firstId) return null;
    const n = Number(firstId);
    if (Number.isNaN(n)) return null;
    const path = getPathFromRoot(n, tree);
    const root = path[0];
    return root?.id != null ? Number(root.id) : null;
}

/** 麵包屑：依 category_id 從分類樹取得父層路徑，組出 首頁 > 系列 > … > 分類 */
function getBreadcrumbs(p: ProductDetailItem | null, tree: ProductCategoryNode[] | null) {
    const items: { label: string; to?: string }[] = [{ label: "首頁", to: "/" }];
    if (!p) return items;
    const categoryIdRaw = p.category_id;
    const firstCatId =
        categoryIdRaw != null && categoryIdRaw !== ""
            ? Number(String(categoryIdRaw).split(",")[0]?.trim())
            : null;
    const path =
        firstCatId != null && !Number.isNaN(firstCatId)
            ? getPathFromRoot(firstCatId, tree)
            : [];
    if (path.length > 0) {
        for (const node of path) {
            const seriesId = Number(node.id);
            if (SERIES_META[seriesId]) {
                items.push({
                    label: SERIES_META[seriesId].label,
                    to: `/new-products/${SERIES_META[seriesId].slug}`
                });
            } else {
                items.push({
                    label: node.label,
                    to: `/products-category/${node.id}`
                });
            }
        }
    } else {
        const seriesId = getSeriesIdFromProduct(p, tree);
        const meta = seriesId != null ? SERIES_META[seriesId] : null;
        if (meta) {
            items.push({ label: meta.label, to: `/new-products/${meta.slug}` });
        }
    }
    return items;
}

const breadcrumbs = computed(() =>
    getBreadcrumbs(product.value, categoryTree.value ?? null)
);

const seriesSlug = computed(() => {
    const id = getSeriesIdFromProduct(product.value, categoryTree.value ?? null);
    return id != null && SERIES_META[id] ? SERIES_META[id].slug : "men";
});

/** 款號顯示：style_num + 選中顏色的 c_no（若無則用 color_id） */
const styleNumDisplay = computed(() => {
    const p = product.value;
    const style = p?.style_num ?? "";
    const c = selectedColor.value;
    if (!c) return style;
    const suffix = c.c_no ?? String(c.color_id);
    return `${style}-${suffix}`;
});

useSeoMeta({
    title: () => product.value ? `${product.value.name_tw} | 商品介紹` : "商品介紹"
});

function bindFancybox() {
    Fancybox.unbind("[data-fancybox]");
    Fancybox.bind("[data-fancybox]");
}

function unbindFancybox() {
    Fancybox.unbind("[data-fancybox]");
    Fancybox.close();
}

onMounted(bindFancybox);
onActivated(bindFancybox);
onUnmounted(unbindFancybox);
onDeactivated(unbindFancybox);
</script>

<template>
    <div class="products_category_page page_container">
        <aside class="page_aside">
            <ProductCategorySidebar
                :series-slug="seriesSlug"
                :category-tree="categoryTree ?? null"
                :default-expanded="true" />
        </aside>
        <main class="page_main">
            <section class="products-wrap pdt_detail-wrap">
                <div v-if="productLoading" class="pdt_detail-loading">
                    載入中...
                </div>
                <template v-else-if="product">
                    <!-- 麵包屑 -->
                    <nav class="breadCrumbs">
                        <ul class="breadCrumbs_list">
                            <li
                                v-for="(item, i) in breadcrumbs"
                                :key="i"
                                class="breadCrumbs_item">
                                <NuxtLink v-if="item.to" :to="item.to">{{ item.label }}</NuxtLink>
                                <span v-else>{{ item.label }}</span>
                            </li>
                        </ul>
                    </nav>

                    <div class="pdt_detail_container">
                        <section class="pdt_detail-hd">
                            <div class="pdt_detail-pic_col">
                                <NuxtLink :to="mainImageUrl" data-fancybox="gallery" class="pdt_detail-pic">
                                    <img
                                        :src="mainImageUrl"
                                        :alt="`${product.name_tw}`"
                                        class="pdt_detail-pic_img" />
                                </NuxtLink>
                                <div v-if="colorList.length > 0" class="pdt_detail-thumbnail_list">
                                    <ul class="pdt_detail-thumbnail_list_inner">
                                        <li
                                            v-for="(c, idx) in colorList"
                                            :key="idx"
                                            class="pdt_detail-thumbnail_item"
                                            :class="{ 'js-active': isSelectedColor(c) }"
                                            @click="selectColor(c)">
                                            <div class="pic">
                                                <img
                                                    :src="c.color_pic_url ?? ''"
                                                    :alt="`${product.name_tw} - 顏色 ${idx + 1}`" />
                                            </div>
                                        </li>
                                    </ul>
                                </div>
                            </div>
                            <div class="pdt_detail-intro_col">
                                <div class="pdt_detail-intro">
                                    <div class="intro_row name_en">
                                        <h3 class="intro_title">{{ product.name_en }}</h3>
                                    </div>
                                    <div class="intro_row name_tw">
                                        <h2 class="intro_title">
                                            {{ product.name_tw }}
                                            <span v-if="selectedColor" class="c_txt">
                                                （{{ selectedColor.c_name ?? selectedColor.c_no ?? `顏色 ${selectedColor.color_id}` }}）
                                            </span>
                                        </h2>
                                    </div>
                                    <div class="intro_row price">
                                        <span class="intro_label">NT$ </span>
                                        <span class="intro_cnt">{{ product.price }}</span>
                                    </div>
                                    <div class="intro_row style_num flex flex-col gap-1">
                                        <span class="intro_label"># 款號：</span>
                                        <span class="intro_cnt">{{ styleNumDisplay }}</span>
                                    </div>
                                    <div v-if="colorList.length > 0" class="intro_row color flex flex-col gap-1">
                                        <span class="intro_label"># 顏色：</span>
                                        <span class="intro_cnt">
                                            <ul class="color_list">
                                                <li
                                                    v-for="(c, idx) in colorList"
                                                    :key="idx"
                                                    class="color_item"
                                                    :class="{ 'js-active': isSelectedColor(c) }"
                                                    @click="selectColor(c)">
                                                    <figure class="color_item-pic">
                                                        <div class="pic">
                                                            <img
                                                                :src="(c.c_pic_url ?? c.color_pic_url) ?? ''"
                                                                :alt="c.c_name ?? c.c_no ?? `顏色 ${idx + 1}`" />
                                                        </div>
                                                        <figcaption class="pic_name">
                                                            {{ c.c_name ?? c.c_no ?? `顏色 ${c.color_id}` }}
                                                        </figcaption>
                                                    </figure>
                                                </li>
                                            </ul>
                                        </span>
                                    </div>
                                    <div v-if="product.size" class="intro_row size flex flex-col gap-1">
                                        <span class="intro_label"># 尺寸：</span>
                                        <span class="intro_cnt">
                                            {{ product.size }}
                                            <template v-if="product.version">
                                                （{{ product.version }}）
                                            </template>
                                        </span>
                                    </div>
                                    <div v-if="product.description" class="intro_row description flex flex-col gap-1">
                                        <span class="intro_label"># 商品特色：</span>
                                        <span class="intro_cnt" v-html="product.description.replace(/\n/g, '<br>')" />
                                    </div>
                                    <div v-if="product.ingredient" class="intro_row ingredient flex flex-col gap-1">
                                        <span class="intro_label"># 材質：</span>
                                        <span class="intro_cnt">{{ product.ingredient }}</span>
                                    </div>
                                    <div v-if="product.label_arr?.length" class="intro_row product_labels flex flex-col gap-1">
                                        <span class="intro_label"># 商品標示：</span>
                                        <span class="intro_cnt">
                                            <ul class="label_list">
                                                <li
                                                    v-for="lb in product.label_arr"
                                                    :key="lb.id"
                                                    class="label_item">
                                                    <figure class="label_item-fig">
                                                        <img
                                                            v-if="lb.pic_url"
                                                            :src="lb.pic_url"
                                                            :alt="lb.name"
                                                            class="label_item-pic" />
                                                        <figcaption class="label_item-name">{{ lb.name }}</figcaption>
                                                    </figure>
                                                </li>
                                            </ul>
                                        </span>
                                    </div>
                                </div>
                            </div>
                        </section>

                        <section class="pdt_detail-bd">
                            <div v-if="product.content" class="pdt_detail-block mb-4">
                                <h2 class="pdt_detail-block_title">商品說明</h2>
                                <div class="html_content pdt_detail-block_content">
                                    <p v-html="product.content.replace(/\n/g, '<br>')" />
                                </div>
                            </div>
                            <div class="pdt_detail-block">
                                <h2 class="pdt_detail-block_title">注意</h2>
                                <main class="pdt_detail-block_content">
                                    <p>
                                        ● 顏色如與顯示器有所誤差，請以實際商品顏色為準。
                                    </p>
                                </main>
                            </div>
                        </section>
                    </div>
                </template>
                <p v-else class="pdt_detail-empty">
                    找不到該商品或已下架。
                </p>
            </section>
        </main>
    </div>
</template>

<style scoped>
@reference "~/assets/css/main.css";

.pdt_detail-wrap {
    @apply px-6 py-4;
}

.pdt_detail-loading,
.pdt_detail-empty {
    @apply py-8 text-center text-gray-500;
}

.breadCrumbs {
    @apply mb-4;
}
.breadCrumbs_list {
    @apply flex flex-wrap items-center gap-1 list-none pl-0;
}
.breadCrumbs_item {
    @apply text-sm text-gray-600;
}
.breadCrumbs_item:not(:last-child)::after {
    content: " > ";
    @apply text-gray-400;
}
.breadCrumbs_item a {
    @apply text-[#9e9e9e] hover:underline;
}

.pdt_detail_container {
    @apply max-w-full;
}

.pdt_detail-hd {
    @apply grid grid-cols-1 md:grid-cols-12 gap-6 mb-8;
}
.pdt_detail-pic_col {
    @apply md:col-span-7;
}
.pdt_detail-intro_col {
    @apply md:col-span-5;
}

.pdt_detail-pic {
    @apply block mb-2 border border-gray-200 overflow-hidden;
}
.pdt_detail-pic_img {
    @apply w-full aspect-square object-cover;
}

.pdt_detail-thumbnail_list {
    @apply border-b-0;
}
.pdt_detail-thumbnail_list_inner {
    @apply flex flex-wrap gap-2 list-none pl-0 mt-2;
}
.pdt_detail-thumbnail_item {
    @apply w-16 h-16 border-2 border-transparent cursor-pointer overflow-hidden rounded;
}
.pdt_detail-thumbnail_item:hover,
.pdt_detail-thumbnail_item.js-active {
    @apply border-[#d71820];
}
.pdt_detail-thumbnail_item .pic {
    @apply w-full h-full;
}
.pdt_detail-thumbnail_item .pic img {
    @apply w-full h-full object-cover;
}

.pdt_detail-intro {
    @apply space-y-4;
}
.intro_row .intro_title {
    @apply font-bold m-0;
}
.intro_row.name_en .intro_title {
    @apply text-lg text-[#59698d];
}
.intro_row.name_tw .intro_title {
    @apply text-xl;
}
.intro_row .intro_label {
    @apply text-[#7283a7];
}
.intro_row .intro_cnt {
    /* @apply text-gray-800; */
}

.intro_row.price .intro_label {
    @apply text-sm text-[#d71820];
}
.intro_row.price .intro_cnt {
    @apply text-lg font-semibold text-[#d71820];
}
.c_txt {
    @apply text-gray-600 font-normal;
}

.color_list {
    @apply flex flex-wrap gap-3 list-none pl-0;
}
.color_item {
    @apply cursor-pointer text-center;
}
.color_item-pic {
    @apply m-0;
}
.color_item .pic {
    @apply w-10 h-10 rounded overflow-hidden border-2 border-transparent;
}
.color_item:hover .pic,
.color_item.js-active .pic {
    @apply border-[#d71820];
}
.color_item .pic img {
    @apply w-full h-full object-cover;
}
.color_item .pic_name {
    @apply text-xs mt-1 text-gray-600;
}

.label_list {
    @apply flex flex-wrap gap-4 list-none pl-0;
}
.label_item {
    @apply inline-flex;
}
.label_item-fig {
    @apply m-0 flex flex-col items-center gap-1;
}
.label_item-pic {
    @apply w-12 h-12 object-contain;
}
.label_item-name {
    @apply text-xs text-gray-600 text-center;
}

.pdt_detail-bd {
    @apply pt-6 space-y-4;
}
.pdt_detail-block_title {
    @apply text-lg font-bold text-[#d71820] mb-2 border-b border-[#d71820] pb-2;
}

.pdt_detail-block_content p {
    @apply mb-2;
}
</style>
