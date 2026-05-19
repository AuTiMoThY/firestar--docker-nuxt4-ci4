<script setup lang="ts">
import { consumeScrollRestorePending } from "~/utils/scrollRestore";

defineOptions({ name: "NewProductsPage" });

definePageMeta({
    key: (route) => route.fullPath,
    /** 上一頁返回時阻止 Nuxt 預設捲到頂端（production 關鍵） */
    scrollToTop: (to) => {
        if (!import.meta.client) return true;
        return !consumeScrollRestorePending(to.path);
    }
});
const route = useRoute();

const seriesId = computed(() => {
    switch (slug.value) {
        case "men":
            return 1;
        case "women":
            return 2;
        case "golf":
            return 3;
    }
});
const pageTitle = computed(() => {
    switch (slug.value) {
        case "men":
            return "男性系列 最新商品";
        case "women":
            return "女性系列 最新商品";
        case "golf":
            return "高爾夫系列 最新商品";
        default:
            return "最新商品";
    }
});

const bannerSrc = computed(() => {
    switch (slug.value) {
        case "men":
            return "/images/men_top.jpg";
        case "women":
            return "/images/women_top.jpg";
        default:
            return "/images/men_top.jpg";
    }
});

const slug = computed(() => {
    const p = route.params.slug;
    return Array.isArray(p) ? p[0] ?? "" : (p as string) ?? "";
});

const { data: newProducts, loading: newProductsLoading } = useAppNewProducts(
    () => seriesId.value ?? 1
);
const { data: categoryTree, loading: categoryLoading } =
    useProductsCategoryTree();

const { saveScroll } = usePageScrollRestore({
    isContentReady: () =>
        !newProductsLoading.value && (newProducts.value?.length ?? 0) > 0
});

useSeoMeta({
    title: pageTitle.value
});
</script>

<template>
    <div class="new_products_page page_container">
        <aside class="page_aside">
            <ProductCategorySidebar
                :series-slug="slug"
                :category-tree="categoryTree ?? null"
                :default-expanded="true" />
        </aside>
        <main class="page_main">
            <section class="page_heading">
                <div class="page_title page_title-style1">{{ pageTitle }}</div>
            </section>
            <section class="new-products-wrap pb-8">
                <div v-if="newProductsLoading" class="products-loading">
                    載入中...
                </div>
                <ul v-else class="new-products-list" @mousedown.capture="saveScroll">
                    <li
                        v-for="product in newProducts"
                        :key="product.id"
                        class="new-products-item">
                        <ProductCard :product="product" />
                    </li>
                </ul>
            </section>
        </main>
    </div>
</template>
<style scoped>
@reference "~/assets/css/main.css";

.new-products-wrap {
    @apply px-8;
}
.new-products-list {
    @apply grid grid-cols-3 gap-4 max-lg:grid-cols-2;
}
</style>
