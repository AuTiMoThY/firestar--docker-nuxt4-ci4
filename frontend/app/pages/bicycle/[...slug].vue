<script setup lang="ts">
import { Fancybox } from "@fancyapps/ui/dist/fancybox/";
import "@fancyapps/ui/dist/fancybox/fancybox.css";

const pageTitle = "自行車系列";
useSeoMeta({
    title: pageTitle
});

const route = useRoute();
const { bicycleCategoryList, loading: categoryLoading } =
    useAppBicycleCategory();

const slugVal = computed(() => {
    const raw = route.params.slug;
    const val = Array.isArray(raw) ? raw[0] : raw;
    return val === undefined || val === null || val === "" ? "" : String(val);
});

const categoryId = computed(() => {
    const val = slugVal.value;
    if (val === "") {
        return bicycleCategoryList.value[0]?.id ?? 0;
    }
    const cat = bicycleCategoryList.value.find(
        (item) => item.custom_link === val
    );
    return cat?.id ?? 0;
});

/** 側邊選單項目：當前類別（或 slug 為空時第一個）設為 active 以高亮 */
const navMenuItems = computed(() =>
    bicycleCategoryList.value.map((item, index) => ({
        label: item.name,
        to: `/bicycle/${item.custom_link}`,
        active:
            slugVal.value === ""
                ? index === 0
                : item.custom_link === slugVal.value
    }))
);

const { bicycleList, loading: bicycleLoading } = useAppBicycle(categoryId);

const bicycleListLoading = computed(
    () =>
        categoryLoading.value ||
        (!!categoryId.value && bicycleLoading.value)
);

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
    <div class="bicycle_page">
        <section class="page_heading">
            <img
                class="block max-sm:hidden aspect-[1200/251]"
                src="/images/banner-about.jpg" />
            <img
                class="hidden max-sm:block aspect-[640/251]"
                src="/images/banner-about.jpg" />
            <div class="page_title">{{ pageTitle }}</div>
        </section>
        <section class="page_container">
            <aside class="page_aside p-4">
                <UNavigationMenu
                    :items="navMenuItems"
                    orientation="vertical"
                    variant="pill"
                    :ui="{
                        list: 'menu-list space-y-2',
                        item: 'menu-item ',
                        link: 'menu-item-link border border-gray-200 rounded-md p-2 hover:bg-gray-100',
                        linkLabel: 'link-label',
                        childList: 'menu-child-list',
                        childLinkLabel: 'menu-child-link-label'
                    }" />
            </aside>
            <main class="page_main p-4">
                <div v-if="bicycleListLoading" class="bicycle-loading">載入中...</div>
                <ul v-else class="bicycle-list">
                    <li
                        class="bicycle-item"
                        v-for="item in bicycleList"
                        :key="item.id">
                        <a :href="item.image_url" data-fancybox="gallery">
                            <img :src="item.cover_url" />
                        </a>
                    </li>
                </ul>
            </main>
        </section>
    </div>
</template>
<style scoped>
@reference "~/assets/css/main.css";

:deep(.menu-item-link[data-active]) {
    @apply bg-[#d71820] text-white border-[#d71820];
}

.bicycle-list {
    @apply grid grid-cols-3 gap-4;
}

.bicycle-item {
    @apply border border-gray-200 rounded-md;
}

.bicycle-item a {
    @apply block overflow-hidden;
}

.bicycle-item img {
    @apply w-full aspect-square object-contain transition-transform duration-300;
}

.bicycle-item:hover img {
    @apply scale-105;
}
</style>