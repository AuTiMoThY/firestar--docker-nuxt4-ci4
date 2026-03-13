<script lang="ts" setup>
definePageMeta({
    middleware: ["auth", "permission"],
});

const title = "法律聲明";
useSeoMeta({ title });

const { hasPermission, isSuperAdmin } = usePermission();
const canEdit = computed(() => isSuperAdmin() || hasPermission("legal.edit"));
const { form, loading, submitError, fetchData, save } = useAppLegal();
const isSubmitting = ref(false);
const showHtmlCode = ref(false);

onMounted(() => {
    fetchData();
});

const handleSave = async () => {
    isSubmitting.value = true;
    try {
        await save();
    } finally {
        isSubmitting.value = false;
    }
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
                        v-if="canEdit"
                        label="儲存"
                        color="primary"
                        icon="i-lucide-save"
                        :loading="loading || isSubmitting"
                        :disabled="loading || isSubmitting"
                        @click="handleSave" />
                </template>
            </UDashboardNavbar>
        </template>
        <template #body>
            <PageLoading v-if="loading" />
            <UCard v-else :ui="{ root: 'overflow-visible', body: 'space-y-4' }">
                <template #header>
                    <h3 class="text-lg font-semibold">頁面內容</h3>
                </template>
                <UFormField label="內文" name="content">
                    <div class="space-y-2">
                        <div v-if="canEdit" class="flex justify-end">
                            <UButton
                                :icon="showHtmlCode ? 'i-lucide-code' : 'i-lucide-eye'"
                                :label="showHtmlCode ? '顯示編輯器' : '顯示 HTML 原始碼'"
                                color="neutral"
                                variant="outline"
                                size="sm"
                                @click="showHtmlCode = !showHtmlCode" />
                        </div>
                        <div v-if="!showHtmlCode">
                            <TiptapEditor
                                v-model="form.content"
                                upload-endpoint="/upload/pages" />
                        </div>
                        <div v-else class="relative">
                            <CodeEditor
                                v-model="form.content"
                                :disabled="loading" />
                        </div>
                    </div>
                </UFormField>
                <div v-if="submitError" class="text-sm text-red-500">
                    {{ submitError }}
                </div>
                <div v-if="canEdit" class="flex justify-end">
                    <UButton
                        label="儲存"
                        color="primary"
                        icon="i-lucide-save"
                        :loading="isSubmitting"
                        :disabled="isSubmitting"
                        @click="handleSave" />
                </div>
            </UCard>
        </template>
    </PageMain>
</template>
