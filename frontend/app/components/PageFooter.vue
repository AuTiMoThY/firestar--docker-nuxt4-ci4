<script setup lang="ts">
const { public: runtimePublic } = useRuntimeConfig();
const basePath = runtimePublic.basePath as string;

const { data: baseData } = useCompanyBase();
</script>

<template>
    <footer class="page_footer">
        <div class="page_footer-row">
            <div class="footer_infos">
                <div class="footer_info info1">
                    <div class="title">經銷店家</div>
                    <div class="subtitle">STORE LOCATOR</div>
                    <p class="txt mb-3">
                        在哪裡找到你的FIRESTAR?<br />Find your local Firestar
                    </p>
                    <UButton label="LET'S GO" to="/store" :ui="{ base: 'bg-[#616161] text-[#fff]' }"></UButton>
                </div>
            </div>
            <div class="footer_logo">
                <img
                    class="logo-img"
                    src="/images/logo2.png"
                    alt="Firestar 方元開發有限公司" />
            </div>
        </div>
        <div class="page_footer-row">
            <ul class="page_footer-links">
                <li class="page_footer-link">
                    <NuxtLink to="/legal">法律聲明</NuxtLink>
                </li>
                <li class="page_footer-link">
                    <NuxtLink to="/faq">常見問題</NuxtLink>
                </li>
                <li class="page_footer-link">
                    <NuxtLink to="/">企業徵才資訊 / Job</NuxtLink>
                </li>
            </ul>
        </div>
        <div class="page_footer-row">
            <p class="page_footer-copyright">
                {{ baseData?.data?.copyright }}
            </p>
        </div>
    </footer>
</template>
<style scoped>
@reference "~/assets/css/main.css";

.page_footer-row:first-child {
    @apply flex items-center justify-between bg-[#ccc] p-4;
}

.page_footer-row:nth-child(2) {
    @apply flex justify-end bg-[#666] px-4 py-1;
}

.footer_info .title {
    @apply text-[#3d3d3d] font-bold;
}
.footer_info .subtitle {
    @apply text-[#3d3d3d] text-xs;
}
.footer_info .txt {
    @apply text-[#666] text-xs;
}

.page_footer-links {
    @apply flex gap-4;
}
.page_footer-link a {
    @apply text-[#fff] text-xs;
}
.page_footer-link a:hover {
    @apply underline;
}

.page_footer-copyright {
    @apply text-[#fff] text-xs text-center bg-[#333] py-2;
}
</style>
