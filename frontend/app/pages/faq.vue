<script lang="ts" setup>
const title = "常見問題";
useSeoMeta({ title });

const { pageData, categoriesData, itemsData } = useAppFaq();

const categories = computed(() =>
    categoriesData.value?.success ? categoriesData.value.data ?? [] : []
);
const items = computed(() =>
    itemsData.value?.success ? itemsData.value.data ?? [] : []
);

const activeCategoryId = ref<number>(0);
const openItemId = ref<number | null>(null);

// 用 computed 決定「實際顯示的分類」，避免 SSR 與 client 因 watch 時序不同造成 hydration 不一致
const effectiveActiveId = computed(() => {
    const list = categories.value;
    const first = list[0];
    if (!list.length || !first) return 0;
    const current = activeCategoryId.value;
    if (current && list.some((c) => c.id === current)) return current;
    return first.id;
});

watch(effectiveActiveId, () => {
    openItemId.value = null;
});

function isActive(id: number) {
    return effectiveActiveId.value === id;
}

const itemsForCategory = computed(() => {
    const id = effectiveActiveId.value;
    if (!id) return [];
    return items.value
        .filter((i) => i.category_id === id)
        .sort((a, b) => a.sort_order - b.sort_order);
});

function toggleItem(id: number) {
    openItemId.value = openItemId.value === id ? null : id;
}

function isItemOpen(id: number) {
    return openItemId.value === id;
}

const pageContent = computed(() =>
    pageData.value?.success ? pageData.value.data?.content ?? "" : ""
);

</script>

<template>
    <div class="about_page">
        <section class="page_heading max-sm:px-4 space-y-4">
            <h1 class="text mb-0 p-4">{{ title }}</h1>
            <h2 class="page_title">問答檢索</h2>
        </section>
        <section class="page_container">
            <main class="page_main p-4">
                <div
                    v-if="pageContent"
                    class="html_content mb-6"
                    v-html="pageContent" />

                <template v-if="categories.length">
                    <div class="faq_tabs mb-6">
                        <button
                            v-for="cat in categories"
                            :key="cat.id"
                            type="button"
                            class="faq_tab"
                            :class="{ faq_tab_active: isActive(cat.id) }"
                            @click="activeCategoryId = cat.id">
                            {{ cat.name }}
                        </button>
                    </div>
                    <div v-if="itemsForCategory.length" class="faq_list">
                        <div
                            v-for="item in itemsForCategory"
                            :key="item.id"
                            class="faq_item"
                            :class="{ faq_item_active: isItemOpen(item.id) }">
                            <h3 class="faq_title flex items-center gap-2" @click="toggleItem(item.id)">
                                <UIcon :name="isItemOpen(item.id) ? 'i-lucide-minus' : 'i-lucide-plus'" class="w-4 h-4 text-[#d32f2f] shrink-0" />
                                <span v-html="item.title || '（無標題）'" />
                            </h3>
                            <div v-show="isItemOpen(item.id)" class="faq_txt">
                                <div
                                    class="faq_txt_inner prose prose-sm max-w-none"
                                    v-html="item.content" />
                            </div>
                        </div>
                    </div>
                    <p v-else class="text-gray-500 py-4">此分類尚無問題。</p>
                </template>
                <p v-else class="text-gray-500 py-4">尚無問題分類。</p>
            </main>
            <aside class="page_aside space-y-8">
                <div class="page_aside-row">
                    <div class="page_aside-title">什麼?沒有你的問題?</div>
                    <div class="page_aside-content">
                        <p class="txt">
                            如果在問答檢索中沒辦法得到您要的答案，或沒有回答到您的問題，可以與我們連絡。
                        </p>
                    </div>
                </div>
                <AsideCompInfo />
            </aside>
        </section>
    </div>
</template>
<style scoped>
@reference "~/assets/css/main.css";

.page_aside {
    @apply bg-[#EBEBEB] p-4;
}

.btn {
    @apply bg-[#d32f2f];
}

.faq_tabs {
    @apply flex flex-wrap gap-2 border-b border-gray-200;
}

.faq_tab {
    @apply px-4 py-2 text-sm font-medium text-gray-600 transition-colors cursor-pointer;
    @apply hover:text-gray-900 hover:bg-gray-100;
    @apply border-b-2 border-transparent;
}

.faq_tab_active {
    @apply text-[#d32f2f] font-semibold relative border-[#d32f2f];
}

/* .faq_tab_active:after {
    @apply content-[''] absolute bottom-0 left-0 w-full h-0.5 bg-[#d32f2f];
} */

.faq_list {
    @apply space-y-4;
}

.faq_item {
    @apply rounded-md;
}

.faq_title {
    @apply py-2 px-4 rounded-md text-[#595757] font-normal tracking-[1px] border border-default;
    @apply cursor-pointer transition-all duration-300;
}

.faq_item_active {
    @apply border border-gray-200;
}

.faq_item_active .faq_title {
    @apply bg-[#e53935] text-white;
}

.faq_item_active .faq_title :deep(span) {
    @apply text-white!;
}

.faq_txt {
    @apply p-4 overflow-hidden transition-all duration-300;
}
</style>
