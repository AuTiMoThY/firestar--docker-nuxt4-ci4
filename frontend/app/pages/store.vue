<script setup lang="ts">
import type { StoreArea } from "~/composables/useAppStore";

const { storeList, loading, fetchStores } = useAppStore();

// 設定頁面標題
const title = "經銷據點";
useSeoMeta({
    title
});

// 地區選項
const areaOptions = [
    { value: "north", label: "北部地區" },
    { value: "middle", label: "中部地區" },
    { value: "south", label: "南部地區" },
    { value: "east", label: "東部地區" },
    { value: "islands", label: "離島地區" }
];

// 當前選中的地區
const selectedArea = ref<StoreArea>("north");

// 依選取地區撈 API 資料
const loadStores = () => {
    fetchStores(selectedArea.value);
};

watch(selectedArea, () => {
    loadStores();
});

onMounted(() => {
    loadStores();
});

// 地區標題和描述
const areaInfo = computed(() => {
    switch (selectedArea.value) {
        case "north":
            return {
                title: "北部地區據點一覽表",
                description: "基隆市、台北市、新北市、桃園市、新竹市、新竹縣"
            };
        case "middle":
            return {
                title: "中部地區據點一覽表",
                description: "苗栗縣、台中市、南投縣、彰化縣、雲林縣"
            };
        case "south":
            return {
                title: "南部地區據點一覽表",
                description: "嘉義縣、台南市、高雄市、屏東縣"
            };
        case "east":
            return {
                title: "東部地區據點一覽表",
                description: "宜蘭縣、花蓮縣、台東縣"
            };
        case "islands":
            return {
                title: "離島地區據點一覽表",
                description: "金門縣"
            };
        default:
            return {
                title: "北部地區據點一覽表",
                description: "基隆市、台北市、新北市、桃園市、新竹市、新竹縣"
            };
    }
});
</script>

<template>
    <div class="store_page">
        <section class="page_heading p-4 space-y-4 hidden max-sm:block">
            <h1 class="text">{{ title }}</h1>
            <h2 class="page_title page_title-style2">全台經銷據點</h2>
        </section>
        <section class="page_heading block max-sm:hidden">
            <img
                class="block max-sm:hidden aspect-[1200/251]"
                src="/images/banner-about.jpg" />
            <div class="page_title page_title-style2">全台經銷據點</div>
        </section>
        <section class="store-content">
            <!-- Area Selector -->
            <select v-model="selectedArea" class="store-area-selector">
                <option
                    v-for="option in areaOptions"
                    :key="option.value"
                    :value="option.value">
                    {{ option.label }}
                </option>
            </select>

            <!-- Store Container -->
            <section class="store-container">
                <h2 class="title">{{ areaInfo.title }}</h2>
                <p class="small-txt">{{ areaInfo.description }}</p>

                <!-- Store List -->
                <div class="store-list">
                    <!-- Table Header -->
                    <div class="store-list-title">
                        <div
                            class="store-item-name"
                            data-rel="門市名稱">
                            門市名稱
                        </div>
                        <div
                            class="store-item-addr"
                            data-rel="地址">
                            地址
                        </div>
                        <div
                            class="store-item-phone"
                            data-rel="電話">
                            電話
                        </div>
                    </div>

                    <!-- Loading -->
                    <div
                        v-if="loading"
                        class="store-item">
                        <div class="store-item-name store-item-loading">載入中…</div>
                        <div class="store-item-addr store-item-loading"></div>
                        <div class="store-item-phone store-item-loading"></div>
                    </div>

                    <!-- Store Items -->
                    <template v-else>
                        <div
                            v-for="(store, index) in storeList"
                            :key="store.id ?? index"
                            class="store-item">
                            <div
                                class="store-item-name"
                                data-rel="門市名稱">
                                {{ store.store }}
                            </div>
                            <div
                                class="store-item-addr"
                                data-rel="地址">
                                {{ store.addr }}
                            </div>
                            <div
                                class="store-item-phone"
                                data-rel="電話">
                                {{ store.phone }}
                            </div>
                        </div>
                        <div
                            v-if="storeList.length === 0"
                            class="store-item">
                            <div class="store-item-name store-item-empty">此地區暫無據點</div>
                            <div class="store-item-addr"></div>
                            <div class="store-item-phone"></div>
                        </div>
                    </template>
                </div>
            </section>
        </section>
    </div>
</template>
<style scoped>
@reference "~/assets/css/main.css";

.store-content {
    @apply px-4 sm:py-8 pb-8;
}

.store-area-selector {
    @apply w-full max-w-xs mb-6 px-4 py-2 border border-gray-300 rounded bg-white text-[#3d3d3d] cursor-pointer;

}

.store-container .title {
    @apply mb-2 text-[#595757] text-center text-xl font-bold max-md:text-left;
}
.store-container .small-txt {
    @apply mb-4 text-[#9e9e9e] text-center text-sm max-md:text-left;
}

.store-list {
    @apply table max-md:block w-full;
}


.store-list-title,
.store-item {
    @apply table-row max-md:block;
}

.store-list-title {
    @apply max-md:hidden;
}

.store-item-name,
.store-item-addr,
.store-item-phone {
    @apply table-cell px-4 py-2 max-md:block;
}

.store-list-title {
    @apply text-[#fff] bg-[#595757];
}

.store-item {
    @apply odd:bg-gray-200 max-md:even:bg-gray-200 max-md:odd:bg-white;
}

.store-item-loading,
.store-item-empty {
    @apply py-6 text-center text-[#9e9e9e];
}
</style>
