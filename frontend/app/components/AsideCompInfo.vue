<script setup lang="ts">
const { data: baseData } = useCompanyBase();

</script>
<template>
    <div class="page_aside-row">
        <div class="page_aside-title">公司資訊</div>
        <div class="page_aside-content">
            <p class="txt">
                {{ baseData?.data?.name }}
            </p>
            <p class="txt">
                地址：<br />{{ baseData?.data?.zipcode }}{{ baseData?.data?.city }}{{ baseData?.data?.district }}{{ baseData?.data?.address }}
            </p>
            <p class="txt">
                電話：<br />{{ baseData?.data?.phone }}
            </p>
            <p class="txt">
                傳真：<br />{{ baseData?.data?.fax }}
            </p>
            <p class="txt">
                信箱：<br />{{ baseData?.data?.email }}
            </p>
        </div>
    </div>
</template>
<style scoped>
@reference "~/assets/css/main.css";
.txt {
    @apply break-all;
}
</style>