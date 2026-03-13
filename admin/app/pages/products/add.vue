<script setup lang="ts">
definePageMeta({
    middleware: ["auth", "permission"]
});

const title = "商品管理 - 新增";
useSeoMeta({
    title
});

const formRef = ref<any>(null);

const handleSubmit = () => {
    formRef.value?.submit();
}
</script>

<template>
    <PageMain>
        <template #header>
            <UDashboardNavbar
                :title="title"
                :ui="{ right: 'gap-3', title: 'text-primary' }">
                <template #leading>
                    <UDashboardSidebarCollapse />
                </template>
                <template #right>
                    <UButton
                        label="返回列表"
                        color="neutral"
                        variant="ghost"
                        :to="'/products'" />
                    <UButton
                        type="button"
                        color="success"
                        icon="i-lucide-save"
                        :loading="formRef?.loading"
                        :disabled="formRef?.loading"
                        @click="handleSubmit()"
                        label="新增商品" />
                </template>
            </UDashboardNavbar>
        </template>
        <template #body>
            <AppProductsFormPage mode="add" ref="formRef" />
        </template>
    </PageMain>
</template>
