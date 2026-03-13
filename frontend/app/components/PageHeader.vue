<script setup lang="ts">
import type { ProductCategoryNode } from "~/composables/useProductsCategoryTree";

/** 手機版選單項目：可為連結或具子項的節點 */
interface MobileMenuItem {
    label: string;
    name_en?: string;
    to?: string;
    children?: MobileMenuItem[];
}

const navLinks = [
    { name_tw: "經銷據點", name_en: "STORE", to: "/store" },
    { name_tw: "男性系列", name_en: "MEN", to: "/new-products/men" },
    { name_tw: "女性系列", name_en: "WOMEN", to: "/new-products/women" },
    { name_tw: "高爾夫系列", name_en: "GOLF", to: "/new-products/golf" },
    { name_tw: "自行車系列", name_en: "BICYCLE", to: "/bicycle" },
    { name_tw: "關於我們", name_en: "ABOUT", to: "/about" }
] as const;

const { data: categoryTree } = useProductsCategoryTree();

/** 將 API 分類節點轉成選單項目（有子層則為資料夾，無子層則為連結） */
function categoryNodeToMenuItem(node: ProductCategoryNode): MobileMenuItem {
    const hasChildren =
        Array.isArray(node.children) && node.children.length > 0;
    if (!hasChildren) {
        return { label: node.label, to: `/products-category/${node.id}` };
    }
    return {
        label: node.label,
        children: node.children!.map(categoryNodeToMenuItem)
    };
}

/** 依根節點標題取得該系列子選單（含「XXX系列 最新商品」） */
function getSeriesSubmenu(
    rootLabel: string,
    newProductsTo: string
): MobileMenuItem[] {
    const tree = categoryTree.value ?? [];
    const root = tree.find((n) => n?.label === rootLabel);
    const latestLabel = `${rootLabel} 最新商品`;
    const latestItem: MobileMenuItem = {
        label: latestLabel,
        to: newProductsTo
    };
    const fromTree = (root?.children ?? []).map(categoryNodeToMenuItem);
    return [latestItem, ...fromTree];
}

/** 手機版主選單（男性/女性/高爾夫改為有子層的節點） */
const mobileMenuItems = computed<MobileMenuItem[]>(() => {
    const [a, b, c, d, e, f] = navLinks;
    const items: MobileMenuItem[] = [
        { label: a.name_tw, name_en: a.name_en, to: a.to },
        {
            label: b.name_tw,
            name_en: b.name_en,
            children: getSeriesSubmenu("男性系列", "/new-products/men")
        },
        {
            label: c.name_tw,
            name_en: c.name_en,
            children: getSeriesSubmenu("女性系列", "/new-products/women")
        },
        {
            label: d.name_tw,
            name_en: d.name_en,
            children: getSeriesSubmenu("高爾夫系列", "/new-products/golf")
        },
        { label: e.name_tw, name_en: e.name_en, to: e.to },
        { label: f.name_tw, name_en: f.name_en, to: f.to }
    ];
    return items;
});

// 手機版選單開關
const mobileMenuOpen = ref(false);

/** 子選單層級堆疊，空為「主選單」 */
const menuLevelStack = ref<{ title: string; items: MobileMenuItem[] }[]>([]);

/** 當前顯示的層級（主選單或堆疊最上層） */
const currentMenuLevel = computed(() => {
    const stack = menuLevelStack.value;
    if (stack.length === 0) {
        return { title: "", items: mobileMenuItems.value };
    }
    const level = stack[stack.length - 1];
    return level ?? { title: "主選單", items: mobileMenuItems.value };
});

function toggleMobileMenu() {
    mobileMenuOpen.value = !mobileMenuOpen.value;
    if (mobileMenuOpen.value) {
        menuLevelStack.value = [];
    }
}

function closeMobileMenu() {
    mobileMenuOpen.value = false;
    menuLevelStack.value = [];
}

/** 返回上一層 */
function goBack() {
    if (menuLevelStack.value.length > 0) {
        menuLevelStack.value = menuLevelStack.value.slice(0, -1);
    }
}

/** 進入子選單 */
function goToSubmenu(item: MobileMenuItem) {
    if (item.children?.length) {
        menuLevelStack.value = [
            ...menuLevelStack.value,
            { title: item.label, items: item.children }
        ];
    }
}

// 路由變更時關閉選單
const route = useRoute();
watch(
    () => route.path,
    () => {
        closeMobileMenu();
    }
);

// 選單開啟時鎖定 body 捲動
watch(mobileMenuOpen, (open) => {
    if (import.meta.client) {
        document.body.style.overflow = open ? "hidden" : "";
    }
});
</script>
<template>
    <div class="top_bar">Hello~歡迎來到Firestar!</div>

    <header class="page_header sticky top-0 z-50">
        <div class="page_header-inner">
            <!-- 手機版漢堡按鈕 -->
            <button
                type="button"
                class="m_menu"
                :class="{ 'js-open': mobileMenuOpen }"
                aria-label="開啟選單"
                :aria-expanded="mobileMenuOpen"
                @click="toggleMobileMenu">
                <div class="group">
                    <div class="line1" />
                    <div class="line2" />
                    <div class="line3" />
                    <div class="line4" />
                </div>
            </button>

            <div class="page_header-logo">
                <NuxtLink to="/" class="block w-full h-full">
                    <img
                        src="/images/logo.svg"
                        alt="Firestar"
                        class="page_header-logo-img block max-lg:hidden" />
                    <img
                        src="/images/logo-m.svg"
                        alt="Firestar"
                        class="page_header-logo-img hidden max-lg:block" />
                </NuxtLink>
            </div>
            <div class="flex gap-4 block max-lg:hidden">
                <nav class="page_nav">
                    <ul class="page_nav-list">
                        <li
                            class="page_nav-item"
                            v-for="link in navLinks"
                            :key="link.to">
                            <NuxtLink :to="link.to" class="page_nav-link">
                                <span class="name_tw">{{ link.name_tw }}</span>
                                <span class="name_en">{{ link.name_en }}</span>
                            </NuxtLink>
                        </li>
                    </ul>
                </nav>
                <div class="page_header-social">
                    <NuxtLink
                        to="http://www.facebook.com/pages/FIRESTAR/121032347941273"
                        class="social-link"
                        target="_blank"
                        rel="noopener">
                        <svg class="social-icon" viewBox="0 0 512 512">
                            <path
                                d="M483.738 0h-455.5C12.641.008-.004 12.66 0 28.262v455.5C.008 499.359 12.66 512.004 28.262 512h455.476c15.606.004 28.258-12.645 28.262-28.25V28.238C511.992 12.641 499.34-.004 483.738 0zm0 0"
                                fill="#4267b2" />
                            <path
                                d="M353.5 512V314h66.75l10-77.5H353.5v-49.36c0-22.386 6.215-37.64 38.316-37.64H432.5V80.371c-7.078-.941-31.363-3.047-59.621-3.047-59 0-99.379 36-99.379 102.14V236.5H207V314h66.5v198zm0 0"
                                fill="#fff" />
                        </svg>
                    </NuxtLink>
                </div>
            </div>
        </div>
    </header>

    <!-- 手機版選單遮罩與面板：僅在 client 渲染，避免 categoryTree / UIcon 造成 SSR 與 client 結構不一致的 hydration 錯誤 -->
    <Teleport to="body">
        <ClientOnly>
            <Transition name="m-menu">
                <div
                    v-show="mobileMenuOpen"
                    class="m_menu_overlay hidden max-lg:block"
                    aria-hidden="true"
                    @click="closeMobileMenu">
                    <nav class="m_menu_panel" @click.stop>
                        <!-- 標題列：非主選單時顯示返回 -->
                        <div class="m_menu_header">
                            <UButton
                                v-if="menuLevelStack.length > 0"
                                icon="i-lucide-chevron-left"
                                size="md"
                                color="neutral"
                                variant="ghost"
                                @click="goBack"
                                :ui="{ base: 'px-0 text-[#595757]' }"
                                >返回</UButton
                            >
                        </div>
                        <div class="m_menu_body">
                            <h2 class="m_menu_title">
                                {{ currentMenuLevel?.title }}
                            </h2>
                            <ul class="m_menu_list lis-n">
                                <li
                                    v-for="(item, idx) in currentMenuLevel?.items ?? []"
                                    :key="item.to ?? item.label + String(idx)">
                                    <!-- 有子層：按鈕展開子選單，右側顯示 UIcon -->
                                    <button
                                        v-if="item.children?.length"
                                        type="button"
                                        class="m_menu_link m_menu_link_btn"
                                        @click="goToSubmenu(item)">
                                        <span class="m_menu_link_text">
                                            <span class="txt1">{{ item.label }}</span>
                                            <span
                                                v-if="item.name_en"
                                                class="small-txt"
                                            >{{ item.name_en }}</span>
                                        </span>
                                        <UIcon
                                            name="i-lucide-chevron-right"
                                            class="size-5 shrink-0" />
                                    </button>
                                    <!-- 無子層：連結 -->
                                    <NuxtLink
                                        v-else
                                        :to="item.to ?? '#'"
                                        class="m_menu_link"
                                        @click="closeMobileMenu">
                                        <span class="m_menu_link_text">
                                            <span class="txt1">{{ item.label }}</span>
                                            <span
                                                v-if="item.name_en"
                                                class="small-txt"
                                            >{{ item.name_en }}</span>
                                        </span>
                                    </NuxtLink>
                                </li>
                            </ul>
                        </div>
                        <!-- 主選單時才顯示社群與標題下的分隔 -->
                        <div
                            v-if="menuLevelStack.length === 0"
                            class="m_menu_social flex gap-3 mt-4">
                            <NuxtLink
                                to="http://www.facebook.com/pages/FIRESTAR/121032347941273"
                                target="_blank"
                                rel="noopener"
                                class="social-link inline-block w-8 h-8"
                                @click="closeMobileMenu">
                                <svg class="w-full h-full" viewBox="0 0 512 512">
                                    <path
                                        d="M483.738 0h-455.5C12.641.008-.004 12.66 0 28.262v455.5C.008 499.359 12.66 512.004 28.262 512h455.476c15.606.004 28.258-12.645 28.262-28.25V28.238C511.992 12.641 499.34-.004 483.738 0zm0 0"
                                        fill="#4267b2" />
                                    <path
                                        d="M353.5 512V314h66.75l10-77.5H353.5v-49.36c0-22.386 6.215-37.64 38.316-37.64H432.5V80.371c-7.078-.941-31.363-3.047-59.621-3.047-59 0-99.379 36-99.379 102.14V236.5H207V314h66.5v198zm0 0"
                                        fill="#fff" />
                                </svg>
                            </NuxtLink>
                        </div>
                    </nav>
                </div>
            </Transition>
            <template #fallback>
                <!-- SSR 不輸出選單 DOM，避免與 client 結構不一致 -->
            </template>
        </ClientOnly>
    </Teleport>
</template>

<style scoped>
@reference "tailwindcss";

/* 手機選單按鈕：僅在小螢幕顯示 */
.m_menu {
    @apply hidden border-0 bg-transparent p-0;
}
@media (max-width: 1024px) {
    .m_menu {
        @apply block;
        width: 30px;
        height: 20px;
        z-index: 101;
        transition: 0.5s cubic-bezier(0.165, 0.84, 0.44, 1);
        cursor: pointer;
    }
    .m_menu .group {
        position: relative;
        width: 100%;
        height: 100%;
        transition: all 0.5s ease;
    }
    .m_menu .group div {
        position: absolute;
        width: 100%;
        height: 3px;
        background-color: #575757;
        border-radius: 3px;
        transition: all 0.5s ease;
    }
    .m_menu .group .line1 {
        top: 0;
    }
    .m_menu .group .line2,
    .m_menu .group .line3 {
        top: 50%;
        transform: translateY(-50%);
    }
    .m_menu .group .line3 {
        opacity: 0;
    }
    .m_menu .group .line4 {
        bottom: 0;
    }
    .m_menu.js-open .group {
        top: -2px;
        transform: rotate(360deg);
    }
    .m_menu.js-open .group .line1,
    .m_menu.js-open .group .line4 {
        top: 0;
        opacity: 0;
    }
    .m_menu.js-open .group .line2 {
        transform: rotate(45deg);
    }
    .m_menu.js-open .group .line3 {
        opacity: 1;
        transform: rotate(-45deg);
    }
}

.lis-n {
    @apply list-none p-0;
}

/* 手機版選單遮罩與面板 */
.m_menu_overlay {
    position: fixed;
    inset: 0;
    z-index: 100;
    background-color: rgba(0, 0, 0, 0.5);
    display: flex;
    align-items: flex-start;
    justify-content: flex-start;
    padding-top: 76px;
    padding-left: 1rem;
}

.m_menu_panel {
    background: linear-gradient(to bottom, #ffffff, #e8e8e8);
    border-radius: 8px;
    padding: 1.5rem;
    min-width: 240px;
    max-width: min(280px, calc(100vw - 2rem));
    box-shadow: 0 4px 20px rgba(0, 0, 0, 0.2);
}

.m_menu_title {
    @apply text-base font-bold text-[#333];
}

.m_menu_title:not(:empty) {
    @apply border-b border-gray-200 my-4 pb-4;
}

.m_menu_list {
    display: flex;
    flex-direction: column;
    gap: 0.25rem;
}

.m_menu_link {
    @apply py-2;
    display: flex;
    flex-direction: row;
    align-items: center;
    justify-content: space-between;
    gap: 0.5rem;
    color: #595757;
    text-decoration: none;
    border-radius: 6px;
    transition: background-color 0.2s;
    width: 100%;
    text-align: left;
}
.m_menu_link_text {
    display: flex;
    flex-direction: column;
    flex: 1;
    min-width: 0;
}
.m_menu_link_btn {
    border: none;
    background: none;
    cursor: pointer;
    font: inherit;
}
.m_menu_link:hover,
.m_menu_link.router-link-active,
.m_menu_link_btn:hover {
    background-color: rgba(0, 0, 0, 0.06);
    color: #333;
}
/* .m_menu_arrow {
    flex-shrink: 0;
    font-size: 0.875rem;
    color: #888;
} */

.m_menu_link .txt1 {
    font-size: 1rem;
    line-height: 1.3;
}

.m_menu_link .small-txt {
    font-size: 0.75rem;
    line-height: 1.2;
    opacity: 0.85;
}

.m_menu_social {
    padding-top: 1rem;
    border-top: 1px solid rgba(0, 0, 0, 0.08);
}

/* 手機選單進出場動畫 */
.m-menu-enter-active,
.m-menu-leave-active {
    transition: opacity 0.3s ease;
}

.m-menu-enter-active .m_menu_panel,
.m-menu-leave-active .m_menu_panel {
    transition: transform 0.3s cubic-bezier(0.165, 0.84, 0.44, 1);
}

.m-menu-enter-from,
.m-menu-leave-to {
    opacity: 0;
}

.m-menu-enter-from .m_menu_panel,
.m-menu-leave-to .m_menu_panel {
    transform: translateX(1rem);
}
</style>
