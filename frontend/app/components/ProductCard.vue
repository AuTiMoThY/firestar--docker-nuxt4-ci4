<script setup lang="ts">
import type { NewProductItem } from "~/composables/useAppNewProducts";

const props = defineProps<{
    product: NewProductItem;
}>();
</script>
<template>
    <NuxtLink :to="`/product/${product.product_id}`" class="app_card">
        <div class="app_card-inner">
            <div class="app_card-image">
                <img
                    :src="product.main_color_pic_url ?? ''"
                    :alt="product.name_tw"
                    loading="lazy" />
            </div>
            <div class="app_card-content">
                <div class="name">
                    {{ product.name_tw }}
                </div>
                <div class="stylenum">#{{ product.style_num }}</div>
                <div class="size">
                    {{ product.size }}
                </div>
                <div class="price">
                    NT$ {{ product.price }}
                </div>
            </div>
        </div>
    </NuxtLink>
</template>
<style scoped>
@reference "~/assets/css/main.css";
.app_card {
    --tw-duration: 0.3s;
    @apply relative block rounded-md cursor-pointer overflow-hidden shadow-[0px_1px_3px_rgba(0,0,0,0.2)] transition-all;
}


.app_card:hover {
    @apply shadow-[0px_1px_10px_rgba(0,0,0,0.2)];
}
.app_card:hover img {
    @apply scale-105;
}

.app_card-image {
    @apply overflow-hidden;
}
.app_card-image img {
    --tw-duration: 0.3s;
    @apply w-full aspect-square object-cover transition-all;
}

.app_card-content {
    @apply p-4 space-y-2;

    .size {
        @apply text-xs text-[#757575];
    }

    .price {
        @apply absolute bottom-4 right-4 font-bold text-[#1565c0];
        @apply max-lg:relative max-lg:bottom-0 max-lg:right-0;
    }
}

</style>
