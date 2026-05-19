<script setup lang="ts">
import type { NavigationMenuItem } from "@nuxt/ui";
import type { ProductCategoryNode } from "~/composables/useProductsCategoryTree";

/** URL slug 對應後台第一層類別名稱 */
const SLUG_TO_LABEL: Record<string, string> = {
    men: "男性系列",
    women: "女性系列",
    golf: "高爾夫系列"
};

const props = withDefaults(
    defineProps<{
        /** 當前系列 slug：men | women | golf */
        seriesSlug: string;
        /** 完整分類樹（由 useProductsCategoryTree 取得），側邊欄會依 seriesSlug 篩出對應根節點 */
        categoryTree: ProductCategoryNode[] | null;
        /** 是否預設全部展開 */
        defaultExpanded?: boolean;
    }>(),
    { defaultExpanded: true }
);

const route = useRoute();

const seriesLabel = computed(() => SLUG_TO_LABEL[props.seriesSlug] ?? null);

/** 僅保留當前系列對應的根節點及其子樹 */
const rootNode = computed(() => {
    const label = seriesLabel.value;
    const list = props.categoryTree;
    if (!label || !Array.isArray(list)) return null;
    const root = list.find((n) => n?.label === label);
    return root ?? null;
});

/** 當前選中的分類 id（來自 query.category，用於高亮與展開對應區塊） */
/** 當前選中的分類 id（來自 query.category 或 products-category/[id] 的 params.id） */
const activeCategoryId = computed(() => {
    const fromQuery = route.query?.category;
    const fromParams = route.params?.id;
    const raw =
        fromQuery != null && fromQuery !== ""
            ? Array.isArray(fromQuery)
                ? fromQuery[0]
                : fromQuery
            : Array.isArray(fromParams)
              ? fromParams?.[0]
              : fromParams;
    if (raw == null || raw === "") return null;
    const n = Number(raw);
    return Number.isNaN(n) ? (raw as string) : n;
});

const basePath = computed(() => `/new-products/${props.seriesSlug}`);

/** 節點或其子孫是否包含當前選中的分類 */
function nodeContainsActive(node: ProductCategoryNode, categoryId: number | string): boolean {
    if (String(node.id) === String(categoryId)) return true;
    if (node.children?.length) {
        return node.children.some((c) => nodeContainsActive(c, categoryId));
    }
    return false;
}

/** 將分類節點轉成 UNavigationMenu 的選單項目 */
function mapNodeToMenuItem(
    node: ProductCategoryNode,
    basePathVal: string,
    activeCategoryIdVal: number | string | null,
    defaultExpandedVal: boolean
): NavigationMenuItem {
    const hasChildren = Array.isArray(node.children) && node.children.length > 0;
    const isActive =
        activeCategoryIdVal != null && String(activeCategoryIdVal) === String(node.id);
    const containsActive =
        activeCategoryIdVal != null && nodeContainsActive(node, activeCategoryIdVal);
    const defaultOpen = defaultExpandedVal || containsActive;

    if (!hasChildren) {
        return {
            label: node.label,
            to: `/products-category/${node.id}`,
            active: isActive,
        };
    }

    return {
        label: node.label,
        defaultOpen,
        active: isActive,
        children: node.children!.map((c) =>
            mapNodeToMenuItem(c, basePathVal, activeCategoryIdVal, defaultExpandedVal)
        )
    };
}

/** 供 UNavigationMenu 使用的選單項目（僅顯示系列根底下的分類樹，不顯示根層級本身） */
const menuItems = computed<NavigationMenuItem[]>(() => {
    const root = rootNode.value;
    if (!root?.children?.length) return [];

    const path = basePath.value;
    const activeId = activeCategoryId.value;
    const defaultExp = props.defaultExpanded;

    return root.children.map((c) =>
        mapNodeToMenuItem(c, path, activeId ?? null, defaultExp)
    );
});

/** 手機版側邊欄開闔狀態 */
const mobileOpen = ref(false);

function toggleMobile() {
    mobileOpen.value = !mobileOpen.value;
}
</script>

<template>
    <aside class="product_category_sidebar">
        <!-- 桌面版：直接顯示導覽，不用 details -->
        <nav class="sidebar_nav sidebar_nav_desktop max-sm:hidden sm:block">
            <UNavigationMenu
                v-if="menuItems.length > 0"
                :items="menuItems"
                orientation="vertical"
                variant="pill"
                :ui="{
                    list: 'menu-list',
                    item: 'menu-item',
                    link: 'menu-item-link justify-between',
                    linkLabel: 'link-label',
                    childList: 'menu-child-list border-[#d2d2d2] pr-5',
                    childLinkLabel: 'menu-child-link-label',
                    linkTrailingIcon: 'arrow'
                }" />
        </nav>
        <!-- 手機版：自製 JS 開闔 -->
        <div class="sidebar_mobile_details max-sm:block sm:hidden">
            <button
                type="button"
                class="sidebar_mobile_summary"
                :aria-expanded="mobileOpen"
                @click="toggleMobile">
                <span>分類選單</span>
                <UIcon
                    :name="mobileOpen ? 'i-lucide-chevron-up' : 'i-lucide-chevron-down'"
                    class="size-5" />
            </button>
            <nav v-show="mobileOpen" class="sidebar_nav">
                <UNavigationMenu
                    v-if="menuItems.length > 0"
                    :items="menuItems"
                    orientation="vertical"
                    variant="pill"
                    :ui="{
                        list: 'menu-list',
                        item: 'menu-item',
                        link: 'menu-item-link justify-between',
                        linkLabel: 'link-label',
                        childList: 'menu-child-list',
                        childLinkLabel: 'menu-child-link-label',
                        linkTrailingIcon: 'arrow'
                    }" />
            </nav>
        </div>
    </aside>
</template>

<style scoped>
@reference "../assets/css/main.css";
.product_category_sidebar {
    /* min-width: 12rem; */
    @apply h-full bg-[#EBEBEB];
}

/* 手機版：自製 JS 開闔，點擊「分類選單」展開/收合 */
.sidebar_mobile_details {
    @apply max-sm:block sm:hidden;
}
.sidebar_mobile_summary {
    @apply flex w-full cursor-pointer items-center justify-between py-3 px-4 font-bold text-[#546e7a] bg-[#e0e0e0] border-b border-gray-300;
}
.sidebar_nav {
    @apply overflow-hidden sticky top-[36px];
}
.sidebar_nav :deep(.menu-list) {
    @apply flex flex-col gap-0.5 py-2;
}
.sidebar_nav :deep(.menu-item-link) {
    @apply px-4 py-2 hover:bg-gray-100 hover:text-gray-900 rounded-none;
}
.sidebar_nav :deep([data-active="true"] .menu-item-link),
.sidebar_nav :deep(.menu-item-link[data-active="true"]) {
    @apply bg-red-50 text-red-700 font-medium;
}


:deep(.menu-item-link .link-label) {
    @apply font-bold text-[#333333];
}

:deep(.menu-item-link .arrow) {
    @apply font-bold text-[#333333];
}

:deep(.menu-child-list .link-label) {
    @apply pl-4 font-normal text-[#546e7a];
}
</style>
