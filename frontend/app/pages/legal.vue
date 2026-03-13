<script lang="ts" setup>
const title = "法律聲明";
useSeoMeta({
    title
});

const { data } = useAppLegal();
</script>
<template>
    <div class="legal_page">
        <section class="page_heading max-sm:px-4 space-y-4">
            <h1 class="text mb-0 p-4">{{ title }}</h1>
            <h2 class="page_title">網站法律聲明</h2>
        </section>
        <section class="page_container">
            <main class="page_main p-4">
                <div class="html_content" v-html="data?.data?.content"></div>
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
