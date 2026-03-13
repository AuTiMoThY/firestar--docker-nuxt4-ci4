<script setup lang="ts">
import { DASHBOARD_SHORTCUT_GROUPS } from "~/constants/dashboard-shortcuts";
import type { DashboardShortcutGroup, DashboardShortcutItem } from "~/constants/dashboard-shortcuts";

definePageMeta({
    middleware: "auth"
});

const title = "首頁";
useSeoMeta({
    title
});

const { user: authUser } = useAuth();
const { stats, loading: statsLoading, fetchStats } = useDashboardStats();
const { hasPermission, isSuperAdmin } = usePermission();

onMounted(() => {
    fetchStats();
});

// 格式化時間（相對或絕對）
const formatTime = (dateString: string): string => {
    if (!dateString) return "";
    const date = new Date(dateString);
    const now = new Date();
    const diff = now.getTime() - date.getTime();
    const minutes = Math.floor(diff / 60000);
    const hours = Math.floor(diff / 3600000);
    const days = Math.floor(diff / 86400000);

    if (minutes < 1) return "剛剛";
    if (minutes < 60) return `${minutes} 分鐘前`;
    if (hours < 24) return `${hours} 小時前`;
    if (days < 7) return `${days} 天前`;

    return date.toLocaleDateString("zh-TW", {
        year: "numeric",
        month: "2-digit",
        day: "2-digit",
        hour: "2-digit",
        minute: "2-digit"
    });
};

const canShowShortcut = (item: DashboardShortcutItem): boolean => {
    if (!item.permission) return true;
    if (isSuperAdmin()) return true;
    return hasPermission(item.permission);
};

const shortcutGroups = computed((): DashboardShortcutGroup[] => {
    return DASHBOARD_SHORTCUT_GROUPS.map((group) => ({
        ...group,
        items: group.items.filter(canShowShortcut),
    })).filter((g) => g.items.length > 0);
});

const statCards = [
    { key: "products" as const, label: "產品總數", to: "/products", icon: "i-lucide-box", color: "primary" },
    { key: "stores" as const, label: "經銷據點", to: "/store", icon: "i-lucide-map-pin", color: "success" },
    { key: "new_products" as const, label: "新產品", to: "/new-products", icon: "i-lucide-circle-star", color: "info" },
];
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
                <template #right />
            </UDashboardNavbar>
        </template>

        <template #body>
            <div class="space-y-6">
                <!-- 歡迎區塊 + 最後更新 -->
                <UCard
                    class="relative bg-gradient-to-br from-primary-50 to-primary-100 dark:from-primary-900/20 dark:to-primary-800/20 border border-primary-200 dark:border-primary-800">
                    <div class="relative z-10">
                        <div class="flex items-center gap-3">
                            <div
                                class="flex items-center p-2 rounded-lg">
                                <UIcon
                                    name="i-lucide-sparkles"
                                    class="w-6 h-6 text-primary-600 dark:text-primary-400" />
                            </div>
                            <h2 class="text-2xl font-bold text-gray-900 dark:text-gray-100">
                                歡迎回來，{{ authUser?.name || authUser?.username }}！
                            </h2>
                        </div>
                        <div class="absolute bottom-0 right-0 text-right">
                            <p class="text-xs text-gray-500 dark:text-gray-400 mb-1">
                                最後更新
                            </p>
                            <p class="text-sm font-medium text-gray-900 dark:text-gray-100">
                                {{
                                    statsLoading
                                        ? "載入中…"
                                        : stats?.last_updated
                                            ? formatTime(stats.last_updated)
                                            : "無資料"
                                }}
                            </p>
                        </div>
                    </div>
                </UCard>

                <!-- 統計卡片 -->
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                    <NuxtLink
                        v-for="card in statCards"
                        :key="card.key"
                        :to="card.to"
                        class="block">
                        <UCard
                            class="hover:ring-2 hover:ring-primary-400 dark:hover:ring-primary-500 transition-all"
                            :ui="{ root: 'h-full' }">
                            <div class="flex items-center gap-4">
                                <div
                                    class="flex items-center justify-center w-12 h-12 rounded-xl"
                                    :class="{
                                        'bg-primary-100 dark:bg-primary-900/40': card.color === 'primary',
                                        'bg-green-100 dark:bg-green-900/40': card.color === 'success',
                                        'bg-blue-100 dark:bg-blue-900/40': card.color === 'info',
                                    }">
                                    <UIcon
                                        :name="card.icon"
                                        class="w-6 h-6"
                                        :class="{
                                            'text-primary-600 dark:text-primary-400': card.color === 'primary',
                                            'text-green-600 dark:text-green-400': card.color === 'success',
                                            'text-blue-600 dark:text-blue-400': card.color === 'info',
                                        }" />
                                </div>
                                <div class="min-w-0 flex-1">
                                    <p class="text-sm text-gray-500 dark:text-gray-400">
                                        {{ card.label }}
                                    </p>
                                    <p class="text-2xl font-bold text-gray-900 dark:text-gray-100">
                                        {{ statsLoading ? "—" : (stats?.[card.key] ?? 0) }}
                                    </p>
                                </div>
                            </div>
                        </UCard>
                    </NuxtLink>
                </div>

                <!-- 快捷入口（依類型分類） -->
                <UCard>
                    <template #header>
                        <h3 class="text-lg font-semibold">快捷入口</h3>
                    </template>
                    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                        <div
                            v-for="group in shortcutGroups"
                            :key="group.label"
                            class="space-y-3">
                            <div class="flex items-center gap-2 text-gray-700 dark:text-gray-300 font-medium">
                                <UIcon :name="group.icon" class="w-4 h-4" />
                                <span>{{ group.label }}</span>
                            </div>
                            <div class="flex flex-wrap gap-2">
                                <NuxtLink
                                    v-for="item in group.items"
                                    :key="item.to"
                                    :to="item.to"
                                    class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-gray-100 dark:bg-gray-800 hover:bg-primary-100 dark:hover:bg-primary-900/30 text-sm transition-colors">
                                    <UIcon :name="item.icon" class="w-4 h-4 shrink-0" />
                                    <span>{{ item.label }}</span>
                                </NuxtLink>
                            </div>
                        </div>
                    </div>
                </UCard>
            </div>
        </template>
    </PageMain>
</template>
