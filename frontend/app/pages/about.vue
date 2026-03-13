<script lang="ts" setup>
const title = "關於我們";
useSeoMeta({
    title
});

const { data: aboutData } = useAppAbout();
</script>
<template>
    <div class="about_page">
        <section class="page_heading p-4 space-y-4 hidden max-sm:block">
            <h1 class="text">{{ title }}</h1>
        </section>
        <section class="page_heading">
            <img
                class="block max-sm:hidden aspect-[1200/251]"
                src="/images/banner-about.jpg" />
            <img
                class="hidden max-sm:block aspect-[640/251]"
                src="/images/banner-about.jpg" />
            <div class="page_title block max-sm:hidden">{{ title }}</div>
        </section>
        <section class="page_container">
            <main class="page_main p-4">
                <div class="html_content" v-html="aboutData?.data?.content"></div>
            </main>
            <aside class="page_aside space-y-8">
                <AsideCompInfo />
                <div class="page_aside-row">
                    <div class="page_aside-title">我有問題</div>
                    <div class="page_aside-content">
                        <p class="txt">
                            對公司或產品有所疑問，還是有購買方面等問題...
                        </p>
                        <UButton to="/faq" class="btn bg-[#d32f2f]"> FAQ </UButton>
                    </div>
                </div>
            </aside>
        </section>
    </div>
</template>
<style scoped>
@reference "~/assets/css/main.css";

.page_aside {
    @apply bg-[#EBEBEB] p-4;
}

/* .btn {
    @apply bg-[#d32f2f];
} */
</style>
