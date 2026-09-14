<script setup lang="ts">
const { public: runtimePublic } = useRuntimeConfig();
const siteUrl = String(runtimePublic.siteUrl || "https://firestar.com.tw").replace(/\/$/, "");
const route = useRoute();

const canonicalUrl = computed(() => {
    const path = route.path === "/" ? "/" : route.path.replace(/\/+$/, "");
    return `${siteUrl}${path}`;
});

// 前台僅讀取公司基本資料，不需登入（API 的 company-base/get 為公開）
const { data: baseData } = await useCompanyBase();

const siteName = computed(
    () => (baseData.value?.data?.name as string) || "Firestar 方元開發有限公司"
);
const description = computed(
    () =>
        (baseData.value?.data?.description as string)
        || "FIRESTAR是台灣運動服飾品牌,吸濕排汗專家,FIRESTAR是針對時下年輕人所設計的運動休閒風品牌。"
);

useHead({
    titleTemplate: (chunk) => {
        return chunk ? `${chunk} - ${siteName.value}` : siteName.value;
    },
    templateParams: {
        separator: "-",
        siteName
    },
    meta: [
        { name: "viewport", content: "width=device-width, initial-scale=1" }
    ],
    link: [
        { rel: "icon", href: "/favicon.ico" },
        { rel: "canonical", href: canonicalUrl }
    ],
    htmlAttrs: {
        lang: "zh-TW"
    }
});

useSeoMeta({
    description,
    // %s 是各頁 useSeoMeta({ title }) 的標題；不可傳 siteName.value 字串快照
    ogTitle: "%s %separator %siteName",
    ogDescription: description,
    ogImage: `${siteUrl}/images/company-logo003.jpg`,
    ogUrl: canonicalUrl,
    ogType: "website",
    ogSiteName: siteName,
    twitterCard: "summary_large_image",
    twitterTitle: "%s %separator %siteName",
    twitterDescription: description,
    twitterImage: `${siteUrl}/images/company-logo003.jpg`
});
</script>

<template>
    <NuxtLayout>
        <!-- KeepAlive 包裝須常駐，詳情頁返回才留得住列表；只快取有 defineOptions name 的列表頁 -->
        <NuxtPage
            :keepalive="{ include: ['ProductsCategoryPage', 'NewProductsPage'] }" />
    </NuxtLayout>
</template>
