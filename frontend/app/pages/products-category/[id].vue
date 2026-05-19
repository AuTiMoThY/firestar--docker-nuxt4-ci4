<script setup lang="ts">
import type { NewProductItem } from "~/composables/useAppNewProducts";
import type { ProductCategoryNode } from "~/composables/useProductsCategoryTree";
import { consumeScrollRestorePending } from "~/utils/scrollRestore";

defineOptions({ name: "ProductsCategoryPage" });

definePageMeta({
    key: (route) => route.fullPath,
    /** 上一頁返回時阻止 Nuxt 預設捲到頂端（production 關鍵） */
    scrollToTop: (to) => {
        if (!import.meta.client) return true;
        return !consumeScrollRestorePending(to.path);
    }
});

const route = useRoute();

const categoryId = computed(() => {
    const p = route.params.id;
    const raw = Array.isArray(p) ? p[0] : p;
    if (raw == null || raw === "") return null;
    const n = Number(raw);
    return Number.isNaN(n) ? null : n;
});

const { data: categoryTree, loading: categoryLoading } =
    useProductsCategoryTree();

/** 系列 ID 對應標題與 banner */
const SERIES_META: Record<
    number,
    { label: string; slug: string; banner: string }
> = {
    1: { label: "男性", slug: "men", banner: "/images/men_top.jpg" },
    2: { label: "女性", slug: "women", banner: "/images/women_top.jpg" },
    3: { label: "高爾夫", slug: "golf", banner: "/images/men_top.jpg" }
};

/** 遞迴將樹節點攤平為 id -> 節點（含 parent_id） */
function flattenTree(
    nodes: ProductCategoryNode[],
    map: Map<number | string, ProductCategoryNode>
): void {
    for (const node of nodes) {
        if (node?.id != null) {
            map.set(node.id, node);
        }
        if (Array.isArray(node.children) && node.children.length) {
            flattenTree(node.children, map);
        }
    }
}

/** 在樹中依 id 找出節點 */
function findNodeById(
    nodes: ProductCategoryNode[] | undefined,
    id: number | string
): ProductCategoryNode | null {
    if (!nodes?.length) return null;
    const idStr = String(id);
    for (const node of nodes) {
        if (String(node.id) === idStr) return node;
        const found = findNodeById(node.children, id);
        if (found) return found;
    }
    return null;
}

/** 由節點往上找根節點 id（系列 id），需傳入整棵樹以查 parent */
function getRootIdFromTree(
    nodes: ProductCategoryNode[],
    node: ProductCategoryNode | null
): number | null {
    if (!node) return null;
    const map = new Map<number | string, ProductCategoryNode>();
    flattenTree(nodes, map);
    let current: ProductCategoryNode | undefined = node;
    while (current) {
        const parentId = current.parent_id;
        if (parentId == null) {
            const num = Number(current.id);
            return Number.isNaN(num) ? null : num;
        }
        current = map.get(parentId);
    }
    return null;
}

const categoryInfo = computed(() => {
    const tree = categoryTree.value;
    const cid = categoryId.value;
    if (!tree?.length || cid == null) {
        return {
            categoryLabel: "",
            seriesId: null as number | null,
            seriesLabel: "",
            seriesSlug: "",
            banner: "/images/men_top.jpg"
        };
    }
    const node = findNodeById(tree, cid);
    const categoryLabel = node?.label ?? "";
    const seriesId = getRootIdFromTree(tree, node);
    const meta = seriesId != null ? SERIES_META[seriesId] : null;
    return {
        categoryLabel,
        seriesId,
        seriesLabel: meta?.label ?? "",
        seriesSlug: meta?.slug ?? "",
        banner: meta?.banner ?? "/images/men_top.jpg"
    };
});

const pageTitle = computed(() => {
    const { seriesLabel, categoryLabel } = categoryInfo.value;
    if (!categoryLabel) return "商品列表";
    if (!seriesLabel) return categoryLabel;
    return `${seriesLabel}系列 ${categoryLabel}`;
});

const bannerSrc = computed(() => categoryInfo.value.banner);
const seriesSlug = computed(() => categoryInfo.value.seriesSlug);

const { data: products, loading: productsLoading } =
    useAppProductsList(categoryId);

/** ProductCard 需 product_id，API 回傳為 id；補齊 NewProductItem 所需欄位（列表 API 未含 size/price） */
const productsForCard = computed<NewProductItem[]>(() =>
    (products.value ?? []).map((p) => ({
        id: p.id,
        product_id: p.id,
        series_id: 0,
        sort_order: 0,
        style_num: p.style_num,
        name_tw: p.name_tw,
        name_en: p.name_en,
        main_color_pic_url: p.main_color_pic_url ?? null,
        size: p.size,
        price: p.price
    }))
);

const { saveScroll } = usePageScrollRestore({
    isContentReady: () => !productsLoading.value && productsForCard.value.length > 0
});

useSeoMeta({
    title: pageTitle
});
</script>

<template>
    <div class="products_category_page page_container">
        <aside class="page_aside">
            <ProductCategorySidebar
                :series-slug="seriesSlug"
                :category-tree="categoryTree ?? null"
                :default-expanded="false" />
        </aside>
        <main class="page_main">
            <section class="page_heading">
                <div class="page_title page_title-style1">{{ pageTitle }}</div>
            </section>
            <section class="products-wrap pb-8">
                <div v-if="productsLoading" class="products-loading">
                    載入中...
                </div>
                <ul
                    v-else
                    class="products-list"
                    @mousedown.capture="saveScroll">
                    <li
                        v-for="product in productsForCard"
                        :key="product.id"
                        class="products-item">
                        <ProductCard :product="product" />
                    </li>
                </ul>
                <p
                    v-if="!productsLoading && productsForCard.length === 0"
                    class="text-gray-500">
                    此分類暫無商品
                </p>
            </section>
        </main>
    </div>
</template>

<style scoped>
@reference "~/assets/css/main.css";

.products-wrap {
    @apply px-8;
}

.products-loading {
    @apply py-8 text-center text-gray-500;
}

.products-list {
    @apply grid grid-cols-3 gap-4 max-sm:grid-cols-2;
}
</style>
