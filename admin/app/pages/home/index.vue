<script setup lang="ts">
import type { BannerItem } from "~/composables/useHomeBanner";
import type { HomeLinkItem } from "~/composables/useHomeLinks";
import type { HomeTopPdtItem } from "~/composables/useHomeTopPdt";
import type { HomeNewPdtItem } from "~/composables/useHomeNewPdt";
import type { ProductListItem } from "~/composables/useAppProducts";
import type { BannerLinkType } from "~/composables/useHomeBanner";
import {
    BANNER_POSITION_TOP,
    BANNER_POSITION_BOTTOM,
    useHomeBanner
} from "~/composables/useHomeBanner";
import { useHomeLinks } from "~/composables/useHomeLinks";
import ImageUploadSingle from "~/components/Form/ImageUploadSingle.vue";
import { useSortable } from "@vueuse/integrations/useSortable";
import { useHomeTopPdt, HomeTopPdt_MAX } from "~/composables/useHomeTopPdt";
import { useHomeNewPdt } from "~/composables/useHomeNewPdt";
import { useAppProducts } from "~/composables/useAppProducts";

definePageMeta({
    middleware: ["auth", "permission"]
});

const title = "首頁管理";
useSeoMeta({ title });

const { hasPermission, isSuperAdmin } = usePermission();
const canEdit = computed(() => isSuperAdmin() || hasPermission("home.edit"));

const {
    fetchByPosition: fetchBanner,
    add: addBanner,
    update: updateBanner,
    remove: removeBanner,
    updateSortOrder: updateBannerSortOrder,
    loading: bannerLoading
} = useHomeBanner();

const {
    fetchList: fetchHomeLinks,
    update: updateHomeLink,
    loading: homeLinksLoading
} = useHomeLinks();

const {
    fetchList: fetchHomeTopPdt,
    add: addHomeTopPdt,
    update: updateHomeTopPdt,
    remove: removeHomeTopPdt,
    updateSortOrder: updateHomeTopPdtSortOrder,
    loading: homeTopPdtLoading
} = useHomeTopPdt();

const {
    fetchList: fetchHomeNewList,
    updateItem: updateHomeNewItem,
    loading: homeNewLoading
} = useHomeNewPdt();
const { data: productsData, fetchData: fetchProducts } = useAppProducts();

// 1. 上方 Banner
const bannerTop = ref<BannerItem[]>([]);
const sortableBannerTop = ref<BannerItem[]>([]);
const bannerTopSortRef = ref<HTMLElement | null>(null);
let bannerTopSortStop: (() => void) | null = null;
const bannerSaveDisabled = ref(false);
// 5. 下方 Banner
const bannerBottom = ref<BannerItem[]>([]);
const sortableBannerBottom = ref<BannerItem[]>([]);
const bannerBottomSortRef = ref<HTMLElement | null>(null);
let bannerBottomSortStop: (() => void) | null = null;

// 2. 最新商品（首頁自訂 3 筆）
const newProductsList = ref<HomeNewPdtItem[]>([]);

// 3. 兩連結
const homeLinks = ref<HomeLinkItem[]>([]);

// 4. 精選商品
const homeTopPdtList = ref<HomeTopPdtItem[]>([]);
const sortableHomeTopPdtList = ref<HomeTopPdtItem[]>([]);
const homeTopPdtSortRef = ref<HTMLElement | null>(null);
let homeTopPdtSortStop: (() => void) | null = null;

// 精選：加入商品用
const productOptions = ref<{ value: number; label: string }[]>([]);
const selectedProductForFeatured = ref<
    { value: number; label: string } | undefined
>();
const homeTopPdtAddOpen = ref(false);

// 精選商品編輯 Modal
const homeTopPdtEditOpen = ref(false);
const homeTopPdtEditItem = ref<HomeTopPdtItem | null>(null);
const homeTopPdtEditForm = ref<{ custom_pic: string }>({ custom_pic: "" });
const homeTopPdtPicUploadRef = ref<InstanceType<typeof ImageUploadSingle> | null>(null);
const homeTopPdtEditSaveDisabled = ref(false);

// Banner 編輯 Modal（上方/下方共用）
const bannerModalOpen = ref(false);
const bannerModalPosition = ref(1);
const bannerEditItem = ref<BannerItem | null>(null);
const bannerForm = ref<{
    pic: string;
    pic_m: string;
    link_type: BannerLinkType;
    link_product_id: number;
    link_url: string;
}>({
    pic: "",
    pic_m: "",
    link_type: "",
    link_product_id: 0,
    link_url: ""
});
const bannerPicUploadRef = ref<InstanceType<typeof ImageUploadSingle> | null>(
    null
);
const bannerPicMUploadRef = ref<InstanceType<typeof ImageUploadSingle> | null>(
    null
);

// 最新商品編輯 Modal
const newProductsModalOpen = ref(false);
const newProductsEditItem = ref<HomeNewPdtItem | null>(null);
const newProductsForm = ref<{ product_id: number; pic: string }>({
    product_id: 0,
    pic: ""
});
const newProductsPicUploadRef = ref<InstanceType<
    typeof ImageUploadSingle
> | null>(null);
const newProductsSaveDisabled = ref(false);

// 首頁連結編輯 Modal
const linkModalOpen = ref(false);
const linkEditId = ref<number | null>(null);
const linkForm = ref({ title: "", url: "", image_path: "" });
const linkPicUploadRef = ref<InstanceType<typeof ImageUploadSingle> | null>(
    null
);
const linkSaveDisabled = ref(false);

// 刪除確認
const deleteConfirmOpen = ref(false);
const deleteTargetBanner = ref<BannerItem | null>(null);
const deleteTargetFeatured = ref<HomeTopPdtItem | null>(null);

const { public: runtimePublic } = useRuntimeConfig();
const apiBase = runtimePublic.apiBase as string;

const loadAll = async () => {
    const [top, bottom, links, featured, newPdt] = await Promise.all([
        fetchBanner(BANNER_POSITION_TOP),
        fetchBanner(BANNER_POSITION_BOTTOM),
        fetchHomeLinks(),
        fetchHomeTopPdt(),
        fetchHomeNewList()
    ]);
    bannerTop.value = top;
    bannerBottom.value = bottom;
    homeLinks.value = links;
    homeTopPdtList.value = featured;
    newProductsList.value = newPdt;
    await nextTick();
    setupHomeTopPdtSortable();
    setupBannerTopSortable();
    setupBannerBottomSortable();
};

const openBannerAdd = (position: number) => {
    bannerEditItem.value = null;
    bannerModalPosition.value = position;
    bannerForm.value = {
        pic: "",
        pic_m: "",
        link_type: "",
        link_product_id: 0,
        link_url: ""
    };
    bannerModalOpen.value = true;
    ensureBannerProductOptions();
};

const openBannerEdit = (item: BannerItem) => {
    bannerEditItem.value = item;
    bannerModalPosition.value = item.position;
    bannerForm.value = {
        pic: item.pic,
        pic_m: item.pic_m,
        link_type: (item.link_type as BannerLinkType) ?? "",
        link_product_id: item.link_product_id ?? 0,
        link_url: item.link_url ?? ""
    };
    bannerModalOpen.value = true;
    ensureBannerProductOptions();
};

const ensureBannerProductOptions = () => {
    if (productOptions.value.length === 0) {
        fetchProducts().then(() => {
            const items = (productsData.value || []) as ProductListItem[];
            productOptions.value = items.map((p) => ({
                value: p.id,
                label: `${p.style_num} - ${p.name_tw} - ${p.name_en}`
            }));
        });
    }
};

const saveBanner = async () => {
    bannerSaveDisabled.value = true;
    await bannerPicUploadRef.value?.upload?.();
    await bannerPicMUploadRef.value?.upload?.();
    const linkType = bannerForm.value.link_type || "";
    const linkProductId =
        linkType === "product" ? bannerForm.value.link_product_id : 0;
    const linkUrl = linkType === "custom" ? bannerForm.value.link_url : "";

    if (bannerEditItem.value) {
        const ok = await updateBanner({
            id: bannerEditItem.value.id,
            pic: bannerForm.value.pic || undefined,
            pic_m: bannerForm.value.pic_m || undefined,
            link_type: linkType,
            link_product_id: linkProductId,
            link_url: linkUrl
        });
        if (ok) {
            bannerModalOpen.value = false;
            await loadAll();
        }
    } else {
        const id = await addBanner({
            position: bannerModalPosition.value,
            pic: bannerForm.value.pic,
            pic_m: bannerForm.value.pic_m,
            link_type: linkType,
            link_product_id: linkProductId,
            link_url: linkUrl
        });
        if (id != null) {
            bannerModalOpen.value = false;
            await loadAll();
        }
    }
    bannerSaveDisabled.value = false;
};

const confirmDeleteBanner = (item: BannerItem) => {
    deleteTargetBanner.value = item;
    deleteConfirmOpen.value = true;
};

const doDeleteBanner = async () => {
    if (!deleteTargetBanner.value) return;
    console.log(deleteTargetBanner.value);
    const ok = await removeBanner(deleteTargetBanner.value.id);
    deleteConfirmOpen.value = false;
    deleteTargetBanner.value = null;
    if (ok) await loadAll();
};

const startEditLink = (link: HomeLinkItem) => {
    linkEditId.value = link.id;
    linkForm.value = {
        title: link.title,
        url: link.url,
        image_path: link.image_path ?? ""
    };
    linkModalOpen.value = true;
};

const saveLink = async () => {
    if (linkEditId.value == null) return;
    linkSaveDisabled.value = true;
    await linkPicUploadRef.value?.upload?.();
    const ok = await updateHomeLink({
        id: linkEditId.value,
        title: linkForm.value.title,
        url: linkForm.value.url,
        image_path: linkForm.value.image_path || undefined
    });
    if (ok) {
        linkModalOpen.value = false;
        linkEditId.value = null;
        await loadAll();
    }
    linkSaveDisabled.value = false;
};

const openNewProductEdit = (item: HomeNewPdtItem) => {
    newProductsEditItem.value = item;
    newProductsForm.value = {
        product_id: item.product_id,
        pic: item.pic ?? ""
    };
    newProductsModalOpen.value = true;
    ensureBannerProductOptions();
};

const saveNewProduct = async () => {
    if (!newProductsEditItem.value) return;
    newProductsSaveDisabled.value = true;
    await newProductsPicUploadRef.value?.upload?.();
    const ok = await updateHomeNewItem({
        id: newProductsEditItem.value.id,
        product_id: newProductsForm.value.product_id || undefined,
        pic: newProductsForm.value.pic || undefined
    });
    if (ok) {
        newProductsModalOpen.value = false;
        await loadAll();
    }
    newProductsSaveDisabled.value = false;
};

const openFeaturedAdd = async () => {
    await fetchProducts(); // 不傳參數，撈取全部商品
    const items = (productsData.value || []) as ProductListItem[];
    productOptions.value = items.map((p) => ({
        value: p.id,
        label: `${p.style_num} - ${p.name_tw} - ${p.name_en}`
    }));
    selectedProductForFeatured.value = undefined;
    homeTopPdtAddOpen.value = true;
};

const handleAddHomeTopPdt = async () => {
    const sel = selectedProductForFeatured.value;
    if (!sel || sel.value <= 0) return;
    const ok = await addHomeTopPdt(sel.value);
    if (ok) {
        homeTopPdtAddOpen.value = false;
        await loadAll();
    }
};

const startEditFeatured = (item: HomeTopPdtItem) => {
    homeTopPdtEditItem.value = item;
    homeTopPdtEditForm.value = { custom_pic: item.custom_pic ?? "" };
    homeTopPdtEditOpen.value = true;
};

const saveHomeTopPdtEdit = async () => {
    if (!homeTopPdtEditItem.value) return;
    homeTopPdtEditSaveDisabled.value = true;
    await homeTopPdtPicUploadRef.value?.upload?.();
    const ok = await updateHomeTopPdt({
        id: homeTopPdtEditItem.value.id,
        custom_pic: homeTopPdtEditForm.value.custom_pic || undefined
    });
    if (ok) {
        homeTopPdtEditOpen.value = false;
        await loadAll();
    }
    homeTopPdtEditSaveDisabled.value = false;
};

const setupHomeTopPdtSortable = () => {
    if (homeTopPdtSortStop) {
        homeTopPdtSortStop();
        homeTopPdtSortStop = null;
    }
    if (!homeTopPdtSortRef.value) return;
    sortableHomeTopPdtList.value = [...homeTopPdtList.value];
    const { stop } = useSortable(homeTopPdtSortRef, sortableHomeTopPdtList, {
        handle: ".home-top-pdt-drag-handle",
        animation: 150,
        draggable: ".home-top-pdt-card",
        ghostClass: "opacity-50",
        fallbackOnBody: true,
        swapThreshold: 0.65,
        onUpdate: async () => {
            const list = sortableHomeTopPdtList.value || [];
            const rows = (Array.from(
                homeTopPdtSortRef.value?.querySelectorAll(".home-top-pdt-card") ?? []
            ) || []) as HTMLElement[];
            const idsAfterDom = rows
                .map((r) => r.dataset.homeTopPdtId)
                .filter(Boolean);
            const map = new Map(
                list
                    .filter((x) => x && x.id !== undefined)
                    .map((x) => [String(x.id), x])
            );
            const newList = idsAfterDom
                .map((id) => map.get(String(id)))
                .filter(Boolean) as HomeTopPdtItem[];
            if (!newList.length || newList.length !== map.size) {
                sortableHomeTopPdtList.value = [...homeTopPdtList.value];
                await nextTick();
                setupHomeTopPdtSortable();
                return;
            }
            const ids = newList.map((x) => x.id);
            const ok = await updateHomeTopPdtSortOrder(ids);
            if (ok) {
                homeTopPdtList.value = [...newList];
                sortableHomeTopPdtList.value = [...newList];
            } else {
                sortableHomeTopPdtList.value = [...homeTopPdtList.value];
            }
            await nextTick();
            setupHomeTopPdtSortable();
        }
    });
    homeTopPdtSortStop = stop;
};

const setupBannerTopSortable = () => {
    if (bannerTopSortStop) {
        bannerTopSortStop();
        bannerTopSortStop = null;
    }
    if (!bannerTopSortRef.value) return;
    sortableBannerTop.value = [...bannerTop.value];
    const { stop } = useSortable(bannerTopSortRef, sortableBannerTop, {
        handle: ".banner-drag-handle",
        animation: 150,
        draggable: ".banner-card",
        ghostClass: "opacity-50",
        fallbackOnBody: true,
        swapThreshold: 0.65,
        onUpdate: async () => {
            const list = sortableBannerTop.value || [];
            const rows = (Array.from(
                bannerTopSortRef.value?.querySelectorAll(".banner-card") ?? []
            ) || []) as HTMLElement[];
            const idsAfterDom = rows
                .map((r) => r.dataset.bannerId)
                .filter(Boolean);
            const map = new Map(
                list
                    .filter((x) => x && x.id !== undefined)
                    .map((x) => [String(x.id), x])
            );
            const newList = idsAfterDom
                .map((id) => map.get(String(id)))
                .filter(Boolean) as BannerItem[];
            if (!newList.length || newList.length !== map.size) {
                sortableBannerTop.value = [...bannerTop.value];
                await nextTick();
                setupBannerTopSortable();
                return;
            }
            const ids = newList.map((x) => x.id);
            const ok = await updateBannerSortOrder(ids);
            if (ok) {
                bannerTop.value = [...newList];
                sortableBannerTop.value = [...newList];
            } else {
                sortableBannerTop.value = [...bannerTop.value];
            }
            await nextTick();
            setupBannerTopSortable();
        }
    });
    bannerTopSortStop = stop;
};

const setupBannerBottomSortable = () => {
    if (bannerBottomSortStop) {
        bannerBottomSortStop();
        bannerBottomSortStop = null;
    }
    if (!bannerBottomSortRef.value) return;
    sortableBannerBottom.value = [...bannerBottom.value];
    const { stop } = useSortable(bannerBottomSortRef, sortableBannerBottom, {
        handle: ".banner-drag-handle",
        animation: 150,
        draggable: ".banner-card",
        ghostClass: "opacity-50",
        fallbackOnBody: true,
        swapThreshold: 0.65,
        onUpdate: async () => {
            const list = sortableBannerBottom.value || [];
            const rows = (Array.from(
                bannerBottomSortRef.value?.querySelectorAll(".banner-card") ?? []
            ) || []) as HTMLElement[];
            const idsAfterDom = rows
                .map((r) => r.dataset.bannerId)
                .filter(Boolean);
            const map = new Map(
                list
                    .filter((x) => x && x.id !== undefined)
                    .map((x) => [String(x.id), x])
            );
            const newList = idsAfterDom
                .map((id) => map.get(String(id)))
                .filter(Boolean) as BannerItem[];
            if (!newList.length || newList.length !== map.size) {
                sortableBannerBottom.value = [...bannerBottom.value];
                await nextTick();
                setupBannerBottomSortable();
                return;
            }
            const ids = newList.map((x) => x.id);
            const ok = await updateBannerSortOrder(ids);
            if (ok) {
                bannerBottom.value = [...newList];
                sortableBannerBottom.value = [...newList];
            } else {
                sortableBannerBottom.value = [...bannerBottom.value];
            }
            await nextTick();
            setupBannerBottomSortable();
        }
    });
    bannerBottomSortStop = stop;
};

const confirmDeleteFeatured = (item: HomeTopPdtItem) => {
    deleteTargetFeatured.value = item;
    deleteConfirmOpen.value = true;
};

const doDeleteFeatured = async () => {
    if (!deleteTargetFeatured.value) return;
    const ok = await removeHomeTopPdt(deleteTargetFeatured.value.id);
    deleteConfirmOpen.value = false;
    deleteTargetFeatured.value = null;
    if (ok) await loadAll();
};

const deleteModalTitle = computed(() => {
    if (deleteTargetBanner.value) return "刪除上方橫幅";
    if (deleteTargetFeatured.value) return "移除精選商品";
    return "確認刪除";
});

const deleteModalDescription = computed(() => {
    if (deleteTargetBanner.value) return "確定要刪除此橫幅嗎？";
    if (deleteTargetFeatured.value) return "確定要從精選商品中移除此項嗎？";
    return "此操作無法復原。";
});

const handleDeleteConfirm = async () => {
    if (deleteTargetBanner.value) await doDeleteBanner();
    else if (deleteTargetFeatured.value) await doDeleteFeatured();
};

onMounted(() => {
    loadAll();
});

onUnmounted(() => {
    if (homeTopPdtSortStop) {
        homeTopPdtSortStop();
        homeTopPdtSortStop = null;
    }
    if (bannerTopSortStop) {
        bannerTopSortStop();
        bannerTopSortStop = null;
    }
    if (bannerBottomSortStop) {
        bannerBottomSortStop();
        bannerBottomSortStop = null;
    }
});

// 當開啟「加入精選」時若 productOptions 為空，再拉一次商品（全部，不限定分類）
watch(homeTopPdtAddOpen, (open) => {
    if (open && productOptions.value.length === 0) {
        fetchProducts().then(() => {
            const items = (productsData.value || []) as ProductListItem[];
            productOptions.value = items.map((p) => ({
                value: p.id,
                label: `${p.style_num} - ${p.name_tw} - ${p.name_en}`
            }));
        });
    }
});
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
                        label="重新載入"
                        color="neutral"
                        variant="outline"
                        icon="i-lucide-refresh-cw"
                        :loading="
                            bannerLoading ||
                            homeLinksLoading ||
                            homeTopPdtLoading ||
                            homeNewLoading
                        "
                        @click="loadAll" />
                </template>
            </UDashboardNavbar>
        </template>
        <template #body>
            <div class="space-y-8">
                <!-- 1. 上方 Banner -->
                <UCard>
                    <template #header>
                        <div class="flex items-center justify-between">
                            <h2 class="text-lg font-semibold">
                                上方橫幅（Banner）
                            </h2>
                            <UButton
                                v-if="canEdit"
                                label="增加 Banner"
                                color="primary"
                                size="sm"
                                icon="i-lucide-plus"
                                @click="openBannerAdd(BANNER_POSITION_TOP)" />
                        </div>
                    </template>
                    <PageLoading v-if="bannerLoading" />
                    <div v-else class="space-y-4">
                        <div ref="bannerTopSortRef" class="space-y-4">
                            <div
                                v-for="item in sortableBannerTop"
                                :key="item.id"
                                :data-banner-id="String(item.id)"
                                class="banner-card banner-item group relative flex items-center gap-4 rounded-lg">
                                <div
                                    v-if="canEdit"
                                    class="banner-drag-handle absolute left-0 top-1/2 z-10 -translate-y-1/2 flex items-center justify-center cursor-grab rounded p-1 text-default-400 bg-white opacity-30 transition-opacity hover:bg-default-100 hover:text-default-600 group-hover:opacity-100 active:cursor-grabbing">
                                    <UIcon
                                        name="i-lucide-grip-vertical"
                                        class="h-4 w-4" />
                                </div>
                                <div class="images flex w-full gap-4">
                                    <div
                                        class="w-2/3 shrink-0 overflow-hidden rounded bg-default-100">
                                        <img
                                            v-if="item.pic_url"
                                            :src="item.pic_url"
                                            alt=""
                                            class="h-full w-full object-cover" />
                                        <span
                                            v-else
                                            class="flex h-full items-center justify-center text-default-400 text-sm">
                                            PC 圖
                                        </span>
                                    </div>
                                    <div
                                        class="w-[calc(33%-var(--spacing)*4)] shrink-0 overflow-hidden rounded bg-default-100">
                                        <img
                                            v-if="item.pic_m_url"
                                            :src="item.pic_m_url"
                                            alt=""
                                            class="h-full w-full object-cover" />
                                        <span
                                            v-else
                                            class="flex h-full items-center justify-center text-default-400 text-xs">
                                            手機圖
                                        </span>
                                    </div>
                                </div>

                                <div v-if="canEdit" class="home-edit-wrap">
                                    <UButton
                                        label="編輯"
                                        variant="outline"
                                        icon="i-lucide-pencil"
                                        @click="openBannerEdit(item)"
                                        :ui="{
                                            base: 'home-edit-btn'
                                        }" />
                                    <UButton
                                        label="刪除"
                                        color="error"
                                        variant="outline"
                                        icon="i-lucide-trash-2"
                                        @click="confirmDeleteBanner(item)"
                                        :ui="{
                                            base: 'home-edit-btn'
                                        }" />
                                </div>
                            </div>
                        </div>
                        <p
                            v-if="sortableBannerTop.length === 0"
                            class="text-default-500 text-sm">
                            尚無橫幅，請點「增加 Banner」。
                        </p>
                    </div>
                </UCard>

                <!-- 2. 最新商品 3 項 -->
                <UCard>
                    <template #header>
                        <h2 class="text-lg font-semibold">
                            最新商品（自訂 3 項）
                        </h2>
                    </template>
                    <PageLoading v-if="homeNewLoading" />
                    <div v-else class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                        <div
                            v-for="(item, idx) in newProductsList"
                            :key="item.id || idx"
                            class="new-product-item relative">
                            <div
                                class="aspect-square bg-default-100 rounded-lg">
                                <img
                                    v-if="
                                        item.pic_url || item.main_color_pic_url
                                    "
                                    :src="
                                        item.pic_url ||
                                        item.main_color_pic_url ||
                                        ''
                                    "
                                    alt=""
                                    class="h-full w-full object-cover" />
                                <span
                                    v-else
                                    class="flex h-full items-center justify-center text-default-400 text-sm">
                                    尚未設定
                                </span>
                            </div>
                            <div v-if="canEdit" class="home-edit-wrap">
                                <UButton
                                    label="編輯"
                                    variant="outline"
                                    icon="i-lucide-pencil"
                                    :ui="{
                                        base: 'home-edit-btn'
                                    }"
                                    @click="openNewProductEdit(item)" />
                            </div>
                        </div>
                    </div>
                </UCard>

                <!-- 3. 兩連結：男性系列 / 女性系列 -->
                <UCard>
                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <div
                            v-for="link in homeLinks"
                            :key="link.id"
                            class="relative rounded-lg home-link-item">
                            <div
                                class="aspect-[250/89] overflow-hidden rounded bg-default-100">
                                <img
                                    v-if="link.image_url"
                                    :src="link.image_url"
                                    alt=""
                                    class="h-full w-full object-cover" />
                                <span
                                    v-else
                                    class="flex h-full items-center justify-center text-default-400 text-sm">
                                    未設定圖片
                                </span>
                            </div>
                            <div v-if="canEdit" class="home-edit-wrap">
                                <UButton
                                    label="編輯"
                                    variant="outline"
                                    icon="i-lucide-pencil"
                                    :ui="{
                                        base: 'home-edit-btn'
                                    }"
                                    @click="startEditLink(link)" />
                            </div>
                        </div>
                    </div>
                </UCard>

                <!-- 4. 精選商品 4 項 -->
                <UCard>
                    <template #header>
                        <div class="flex items-center justify-between">
                            <h2 class="text-lg font-semibold">
                                精選商品（最多 4 項）
                            </h2>
                            <UButton
                                v-if="canEdit && homeTopPdtList.length < HomeTopPdt_MAX"
                                label="加入精選商品"
                                color="primary"
                                size="sm"
                                icon="i-lucide-plus"
                                @click="openFeaturedAdd" />
                        </div>
                    </template>
                    <PageLoading v-if="homeTopPdtLoading" />
                    <div v-else class="grid grid-cols-2 gap-4 sm:grid-cols-4">
                        <div ref="homeTopPdtSortRef" class="contents">
                            <div
                                v-for="item in sortableHomeTopPdtList"
                                :key="item.id"
                                :data-home-top-pdt-id="String(item.id)"
                                class="home-top-pdt-card group relative">
                                <div
                                    v-if="canEdit"
                                    class="home-top-pdt-drag-handle absolute right-2 top-2 z-10 cursor-grab rounded p-1 text-default-400 opacity-30 transition-opacity hover:bg-default-100 hover:text-default-600 group-hover:opacity-100 active:cursor-grabbing">
                                    <UIcon
                                        name="i-lucide-grip-vertical"
                                        class="h-4 w-4" />
                                </div>
                                <div
                                    class="aspect-square overflow-hidden rounded bg-default-100">
                                    <img
                                        v-if="item.pic_url"
                                        :src="item.pic_url"
                                        alt=""
                                        class="h-full w-full object-cover" />
                                    <span
                                        v-else
                                        class="flex h-full items-center justify-center text-default-400 text-sm">
                                        無圖
                                    </span>
                                </div>
                                <div v-if="canEdit" class="home-edit-wrap">
                                    <UButton
                                    label="編輯"
                                    variant="outline"
                                    icon="i-lucide-pencil"
                                    :ui="{
                                        base: 'home-edit-btn'
                                    }"
                                    @click="startEditFeatured(item)" />
                                    <UButton
                                        label="移除"
                                        size="xs"
                                        color="error"
                                        variant="outline"
                                        icon="i-lucide-trash-2"
                                        :ui="{ base: 'home-edit-btn' }"
                                        @click="confirmDeleteFeatured(item)" />
                                </div>
                            </div>
                        </div>
                        <div
                            v-for="i in HomeTopPdt_MAX - homeTopPdtList.length"
                            :key="`empty-f-${i}`"
                            class="flex aspect-square items-center justify-center rounded-lg border border-dashed border-default-300 bg-default-50 text-default-400 text-sm">
                            空位
                        </div>
                    </div>
                </UCard>

                <!-- 5. 下方 Banner -->
                <UCard>
                    <template #header>
                        <div class="flex items-center justify-between">
                            <h2 class="text-lg font-semibold">
                                下方橫幅（Banner）
                            </h2>
                            <UButton
                                v-if="canEdit"
                                label="增加 Banner"
                                color="primary"
                                size="sm"
                                icon="i-lucide-plus"
                                @click="
                                    openBannerAdd(BANNER_POSITION_BOTTOM)
                                " />
                        </div>
                    </template>
                    <PageLoading v-if="bannerLoading" />
                    <div v-else class="space-y-4">
                        <div ref="bannerBottomSortRef" class="contents">
                            <div
                                v-for="item in sortableBannerBottom"
                                :key="item.id"
                                :data-banner-id="String(item.id)"
                                class="banner-card banner-item relative flex items-center gap-4 rounded-lg group">
                                <div
                                    v-if="canEdit"
                                    class="banner-drag-handle absolute right-0 top-0 z-10 cursor-grab rounded p-1 text-default-400 opacity-30 transition-opacity hover:bg-default-100 hover:text-default-600 group-hover:opacity-100 active:cursor-grabbing"
                                    title="拖曳排序">
                                    <UIcon
                                        name="i-lucide-grip-vertical"
                                        class="h-4 w-4" />
                                </div>
                                <div class="images flex w-full gap-4">
                                    <div
                                        class="w-2/3 shrink-0 overflow-hidden rounded bg-default-100">
                                        <img
                                            v-if="item.pic_url"
                                            :src="item.pic_url"
                                            alt=""
                                            class="h-full w-full object-cover" />
                                        <span
                                            v-else
                                            class="flex h-full items-center justify-center text-default-400 text-sm">
                                            PC 圖
                                        </span>
                                    </div>
                                    <div
                                        class="w-[calc(33%-var(--spacing)*4)] shrink-0 overflow-hidden rounded bg-default-100">
                                        <img
                                            v-if="item.pic_m_url"
                                            :src="item.pic_m_url"
                                            alt=""
                                            class="h-full w-full object-cover" />
                                        <span
                                            v-else
                                            class="flex h-full items-center justify-center text-default-400 text-xs">
                                            手機圖
                                        </span>
                                    </div>
                                </div>

                                <div v-if="canEdit" class="home-edit-wrap">
                                    <UButton
                                        label="編輯"
                                        variant="outline"
                                        icon="i-lucide-pencil"
                                        @click="openBannerEdit(item)"
                                        :ui="{
                                            base: 'home-edit-btn'
                                        }" />
                                    <UButton
                                        label="刪除"
                                        color="error"
                                        variant="outline"
                                        icon="i-lucide-trash-2"
                                        @click="confirmDeleteBanner(item)"
                                        :ui="{
                                            base: 'home-edit-btn'
                                        }" />
                                </div>
                            </div>
                        </div>
                        <p
                            v-if="sortableBannerBottom.length === 0"
                            class="text-default-500 text-sm">
                            尚無橫幅，請點「增加 Banner」。
                        </p>
                    </div>
                </UCard>
            </div>

            <!-- Banner 編輯 Modal -->
            <UModal v-model:open="bannerModalOpen" title="橫幅圖片與連結">
                <template #body>
                    <div class="space-y-4">
                        <ImageUploadSingle
                            ref="bannerPicUploadRef"
                            v-model="bannerForm.pic"
                            label="PC 用圖片"
                            name="banner_pic"
                            upload-endpoint="/upload/banner"
                            :preview-base-url="`${apiBase}/uploads/banner/`"
                            preview-aspect-ratio="1200/512" />
                        <ImageUploadSingle
                            ref="bannerPicMUploadRef"
                            v-model="bannerForm.pic_m"
                            label="手機用圖片（可選）"
                            name="banner_pic_m"
                            upload-endpoint="/upload/banner"
                            :preview-base-url="`${apiBase}/uploads/banner/`"
                            preview-aspect-ratio="1/1" />

                        <UFormField label="點擊橫幅後的連結">
                            <div class="flex flex-col gap-3">
                                <div class="flex flex-wrap gap-4">
                                    <label
                                        class="flex cursor-pointer items-center gap-2">
                                        <input
                                            v-model="bannerForm.link_type"
                                            type="radio"
                                            value=""
                                            class="rounded-full border-default-300" />
                                        <span class="text-sm">不設定連結</span>
                                    </label>
                                    <label
                                        class="flex cursor-pointer items-center gap-2">
                                        <input
                                            v-model="bannerForm.link_type"
                                            type="radio"
                                            value="product"
                                            class="rounded-full border-default-300" />
                                        <span class="text-sm"
                                            >從商品中選擇</span
                                        >
                                    </label>
                                    <label
                                        class="flex cursor-pointer items-center gap-2">
                                        <input
                                            v-model="bannerForm.link_type"
                                            type="radio"
                                            value="custom"
                                            class="rounded-full border-default-300" />
                                        <span class="text-sm">自訂連結</span>
                                    </label>
                                </div>
                                <div
                                    v-if="bannerForm.link_type === 'product'"
                                    class="mt-1">
                                    <USelectMenu
                                        :model-value="
                                            productOptions.find(
                                                (o) =>
                                                    o.value ===
                                                    bannerForm.link_product_id
                                            ) || undefined
                                        "
                                        :items="productOptions"
                                        value-attribute="value"
                                        option-attribute="label"
                                        placeholder="請選擇商品"
                                        class="w-full"
                                        @update:model-value="
                                            (opt) => {
                                                bannerForm.link_product_id = (opt as { value: number; label: string } | undefined)?.value ?? 0;
                                            }
                                        " />
                                    <p class="mt-1 text-xs text-default-500">
                                        點擊橫幅時將導向該商品頁
                                    </p>
                                </div>
                                <div
                                    v-else-if="
                                        bannerForm.link_type === 'custom'
                                    "
                                    class="mt-1">
                                    <UInput
                                        v-model="bannerForm.link_url"
                                        placeholder="例：https://example.com 或 /new-products"
                                        class="w-full" />
                                    <p class="mt-1 text-xs text-default-500">
                                        可填完整網址或站內路徑
                                    </p>
                                </div>
                            </div>
                        </UFormField>

                        <div class="flex justify-end gap-2">
                            <UButton
                                label="取消"
                                variant="outline"
                                @click="bannerModalOpen = false" />
                            <UButton
                                label="儲存"
                                color="primary"
                                :disabled="bannerSaveDisabled"
                                @click="saveBanner" />
                        </div>
                    </div>
                </template>
            </UModal>

            <!-- 最新商品編輯 Modal -->
            <UModal v-model:open="newProductsModalOpen" title="編輯最新商品">
                <template #body>
                    <div class="space-y-4">
                        <UFormField label="選擇商品">
                            <USelectMenu
                                :model-value="
                                    productOptions.find(
                                        (o) =>
                                            o.value ===
                                            newProductsForm.product_id
                                    ) || undefined
                                "
                                :items="productOptions"
                                value-attribute="value"
                                option-attribute="label"
                                placeholder="請選擇商品"
                                class="w-full"
                                @update:model-value="
                                    (opt) => {
                                        newProductsForm.product_id = (opt as { value: number; label: string } | undefined)?.value ?? 0;
                                    }
                                " />
                        </UFormField>
                        <ImageUploadSingle
                            ref="newProductsPicUploadRef"
                            v-model="newProductsForm.pic"
                            label="首頁用圖片（可覆蓋商品主圖）"
                            name="home_new_pdt_pic"
                            upload-endpoint="/upload/home-new-pdt"
                            :preview-base-url="`${apiBase}/uploads/home_new_pdt/`"
                            preview-max-height="180px"
                            preview-aspect-ratio="1/1" />
                        <div class="flex justify-end gap-2">
                            <UButton
                                label="取消"
                                variant="outline"
                                @click="newProductsModalOpen = false" />
                            <UButton
                                label="儲存"
                                color="primary"
                                :disabled="newProductsSaveDisabled"
                                @click="saveNewProduct" />
                        </div>
                    </div>
                </template>
            </UModal>

            <!-- 首頁連結編輯 Modal -->
            <UModal v-model:open="linkModalOpen" title="編輯首頁連結">
                <template #body>
                    <div class="space-y-4">
                        <ImageUploadSingle
                            ref="linkPicUploadRef"
                            v-model="linkForm.image_path"
                            label="圖片"
                            name="home_link_image"
                            upload-endpoint="/upload/home-links"
                            :preview-base-url="`${apiBase}/uploads/home_links/`"
                            preview-aspect-ratio="250/89" />
                        <UFormField label="標題">
                            <UInput
                                v-model="linkForm.title"
                                placeholder="例：男性系列最新商品" />
                        </UFormField>
                        <UFormField label="連結網址">
                            <UInput
                                v-model="linkForm.url"
                                placeholder="例：/new-products/men" />
                        </UFormField>
                        <div class="flex justify-end gap-2">
                            <UButton
                                label="取消"
                                variant="outline"
                                @click="
                                    linkModalOpen = false;
                                    linkEditId = null;
                                " />
                            <UButton
                                label="儲存"
                                color="primary"
                                :disabled="linkSaveDisabled"
                                @click="saveLink" />
                        </div>
                    </div>
                </template>
            </UModal>

            <!-- 精選商品編輯 Modal -->
            <UModal v-model:open="homeTopPdtEditOpen" title="編輯精選商品">
                <template #body>
                    <div class="space-y-4">
                        <UFormField label="當前商品" v-if="homeTopPdtEditItem">
                            <p class="text-default-700 truncate font-medium">
                                {{ homeTopPdtEditItem?.style_num }} - {{ homeTopPdtEditItem?.name_tw }}
                            </p>
                        </UFormField>
                        <ImageUploadSingle
                            ref="homeTopPdtPicUploadRef"
                            v-model="homeTopPdtEditForm.custom_pic"
                            label="首頁用圖片（可覆蓋商品主圖）"
                            name="home_top_pdt_pic"
                            upload-endpoint="/upload/featured"
                            :preview-base-url="`${apiBase}/uploads/featured/`"
                            preview-max-height="180px"
                            preview-aspect-ratio="1/1" />
                        <div class="flex justify-end gap-2">
                            <UButton
                                label="取消"
                                variant="outline"
                                @click="homeTopPdtEditOpen = false" />
                            <UButton
                                label="儲存"
                                color="primary"
                                :disabled="homeTopPdtEditSaveDisabled"
                                @click="saveHomeTopPdtEdit" />
                        </div>
                    </div>
                </template>
            </UModal>

            <!-- 加入精選商品 Modal -->
            <UModal v-model:open="homeTopPdtAddOpen" title="加入精選商品">
                <template #body>
                    <div class="space-y-4">
                        <UFormField label="選擇商品">
                            <USelectMenu
                                v-model="selectedProductForFeatured"
                                :items="productOptions"
                                value-attribute="value"
                                option-attribute="label"
                                placeholder="請選擇商品"
                                class="w-full" />
                        </UFormField>
                        <div class="flex justify-end gap-2">
                            <UButton
                                label="取消"
                                variant="outline"
                                @click="homeTopPdtAddOpen = false" />
                            <UButton
                                label="加入"
                                color="primary"
                                :disabled="!selectedProductForFeatured"
                                @click="handleAddHomeTopPdt" />
                        </div>
                    </div>
                </template>
            </UModal>

            <!-- 刪除確認 -->
            <DeleteConfirmModal
                v-model:open="deleteConfirmOpen"
                :title="deleteModalTitle"
                :description="deleteModalDescription"
                :on-confirm="handleDeleteConfirm" />
        </template>
    </PageMain>
</template>

<style scoped>
@reference "../../assets/css/main.css";
.banner-item:hover .home-edit-wrap,
.new-product-item:hover .home-edit-wrap,
.home-link-item:hover .home-edit-wrap,
.home-top-pdt-card:hover .home-edit-wrap {
    @apply opacity-100;
}

.home-edit-wrap {
    @apply absolute inset-0 flex items-center justify-center gap-2 bg-[#000000]/50 opacity-30 transition-opacity duration-300;
}

:deep(.home-edit-btn) {
    @apply backdrop-blur-sm bg-white hover:bg-white;
    @apply drop-shadow-[0_0_10px_rgba(255,255,255,0)] hover:drop-shadow-[0_0_15px_rgba(255,255,255,0.8)];
}
</style>
