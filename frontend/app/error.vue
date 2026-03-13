<script setup lang="ts">
import type { NuxtError } from "#app";

const props = defineProps<{ error: NuxtError }>();

// 避免畫面上出現 "undefined"（例如 SSR 錯誤無 message 時）
const statusCode = computed(() => {
    const n = props.error?.status ?? props.error?.statusCode;
    return n != null && Number.isFinite(Number(n)) ? Number(n) : 500;
});
const statusText = computed(() => {
    const t =
        props.error?.statusText ??
        props.error?.statusMessage ??
        (statusCode.value === 404 ? "找不到頁面" : "伺服器暫時無法處理");
    return typeof t === "string" && t.length > 0 ? t : "伺服器暫時無法處理";
});
const description = computed(() => {
    const msg = props.error?.message;
    if (typeof msg === "string" && msg.length > 0 && msg !== "undefined") {
        return msg;
    }
    return "此頁面暫時無法使用，請稍後再試。";
});
</script>

<template>
    <div class="min-h-screen grid place-content-center px-4 text-center font-sans antialiased">
        <div class="max-w-md">
            <h1 class="text-[80px] sm:text-[110px] font-semibold leading-none tabular-nums text-[#020420] dark:text-white">
                {{ statusCode }}
            </h1>
            <h2 class="mt-2 text-2xl sm:text-3xl font-semibold text-[#020420] dark:text-white">
                {{ statusText }}
            </h2>
            <p class="mt-4 text-[#64748B]">
                {{ description }}
            </p>
            <NuxtLink
                to="/"
                class="mt-6 inline-block rounded-md bg-gray-800 px-4 py-2 text-white hover:opacity-90">
                返回首頁
            </NuxtLink>
        </div>
    </div>
</template>
