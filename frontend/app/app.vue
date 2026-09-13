<script setup lang="ts">
useHead({
    meta: [
        { name: "viewport", content: "width=device-width, initial-scale=1" }
    ],
    link: [{ rel: "icon", href: "/favicon.ico" }],
    htmlAttrs: {
        lang: "zh-TW"
    }
});

// 前台僅讀取公司基本資料，不需登入（API 的 company-base/get 為公開）
const { data: baseData } = useCompanyBase();

const title = computed(
    () => (baseData.value?.data?.name as string) || "Project Name"
);
const description = computed(
    () => (baseData.value?.data?.description as string) || "Project Description"
);

useSeoMeta({
    titleTemplate: (chunk) => {
        return chunk ? `${chunk} - ${title.value}` : title.value;
    },
    description,
    ogTitle: title.value,
    ogDescription: description,
    ogImage: "/images/company-logo003.jpg"
});

// onMounted(async () => {
//     await getCompanyBase();
//     console.log(baseData.value);
// });
</script>

<template>
    <NuxtLayout>
        <!-- KeepAlive 包裝須常駐，詳情頁返回才留得住列表；只快取有 defineOptions name 的列表頁 -->
        <NuxtPage
            :keepalive="{ include: ['ProductsCategoryPage', 'NewProductsPage'] }" />
    </NuxtLayout>
</template>
