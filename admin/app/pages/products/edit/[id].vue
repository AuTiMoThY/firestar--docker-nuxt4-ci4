<script setup lang="ts">
definePageMeta({
    middleware: ["auth", "permission"]
});

const route = useRoute();
const id = computed(() => Number(route.params.id));
const title = computed(() => `商品管理 - 編輯 #${id.value}`);
useSeoMeta({
    title: title.value
});

const initialData = computed(() => ({ id: id.value }));

const formRef = ref<any>(null);

const handleSubmit = () => {
    formRef.value?.submit();
};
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
                        label="儲存商品" />
                </template>
            </UDashboardNavbar>
        </template>
        <template #body>
            <AppProductsFormPage mode="edit" :initial-data="initialData" ref="formRef" />
        </template>
    </PageMain>
</template>
