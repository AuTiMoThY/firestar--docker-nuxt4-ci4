<script setup lang="ts">
const title = "首頁";
useSeoMeta({
    title
});

const { bannerTopList, bannerBottomList } = useHomeBanner();
const { homeNewPdtList } = useHomeNewPdt();
const { homeLinksList } = useHomeLinks();
const { homeTopPdtList } = useHomeTopPdt();

</script>
<template>
    <main class="page_main">
        <section class="banner">
            <div class="banner-list space-y-3">
                <div
                    v-for="item in bannerTopList"
                    :key="item.id"
                    class="banner-item"
                    :data-id="item.id">
                    <NuxtLink :to="item.link">
                        <div class="pic">
                            <img
                                v-if="item.image"
                                class="img aspect-[1200/512] block max-sm:hidden"
                                :src="item.image"
                                alt="" />
                            <img
                                v-if="item.image_mobile"
                                class="img aspect-square hidden max-sm:block"
                                :src="item.image_mobile"
                                alt="" />
                        </div>
                    </NuxtLink>
                </div>
            </div>
        </section>
        <section class="home-new-pdt">
            <ul class="home-new-pdt-list">
                <li class="home-new-pdt-item" v-for="item in homeNewPdtList" :key="item.id">

                    <NuxtLink :to="item.link">
                        <div class="pic">
                            <img
                                v-if="item.image"
                                class="img aspect-square"
                                :src="item.image"
                                alt="" />
                        </div>
                    </NuxtLink>
                </li>
            </ul>
        </section>

        <section class="home-links">
            <ul class="home-links-list">
                <li class="home-links-item" v-for="item in homeLinksList" :key="item.id">
                    <NuxtLink :to="item.link">
                        <div class="pic">
                            <img
                                v-if="item.image"
                                class="img aspect-[600/214]"
                                :src="item.image"
                                alt="" />
                        </div>
                    </NuxtLink>
                </li>
            </ul>
        </section>

        <section class="home-top-pdt">
            <div class="section-title">精選商品</div>
            <ul class="home-top-pdt-list">
                <li class="home-top-pdt-item" v-for="item in homeTopPdtList" :key="item.id">
                    <NuxtLink :to="item.link">
                        <div class="pic">
                            <img
                                v-if="item.image"
                                class="img aspect-square"
                                :src="item.image"
                                alt="" />
                        </div>
                    </NuxtLink>
                </li>
            </ul>
        </section>


        <section class="banner" v-if="bannerBottomList.length > 0">
            <div class="banner-list space-y-3">
                <div
                    v-for="item in bannerBottomList"
                    :key="item.id"
                    class="banner-item"
                    :data-id="item.id">
                    <NuxtLink :to="item.link">
                        <div class="pic">
                            <img
                                v-if="item.image"
                                class="img aspect-[1200/512] block max-sm:hidden"
                                :src="item.image"
                                alt="" />
                            <img
                                v-if="item.image_mobile"
                                class="img aspect-square hidden max-sm:block"
                                :src="item.image_mobile"
                                alt="" />
                        </div>
                    </NuxtLink>
                </div>
            </div>
        </section>
    </main>
</template>
<style scoped>
@reference "~/assets/css/main.css";
.banner-item .pic,
.home-new-pdt-item .pic,
.home-links-item .pic,
.home-top-pdt-item .pic {
    @apply overflow-hidden;
}

.home-new-pdt-item:hover .img,
.home-links-item:hover .img,
.home-top-pdt-item:hover .img {
    @apply scale-105;
}

.banner-item .img,
.home-new-pdt-item .img,
.home-links-item .img,
.home-top-pdt-item .img {
    @apply w-full object-cover transition-all duration-300;
}

.home-new-pdt-list {
    @apply grid grid-cols-3 max-sm:grid-cols-1 gap-2 p-2;
}

.home-links-list {
    @apply grid grid-cols-2 max-sm:grid-cols-1;
}

.home-top-pdt {
    @apply pt-4 pb-2;
}

.home-top-pdt .section-title {
    @apply flex items-center justify-center bg-[#666] text-2xl font-bold text-white p-2 tracking-[1rem];
}

.home-top-pdt-list {
    @apply grid grid-cols-4 max-sm:grid-cols-1 gap-2 p-2;
}
</style>
