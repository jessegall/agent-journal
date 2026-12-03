<script setup lang="ts">
import UsageMeterRow from "./UsageMeterRow.vue";
import UsageWindows from "./UsageWindows.vue";
import SpendSummary from "./SpendSummary.vue";
import SwitchCase from "@components/tabs/SwitchCase.vue";

defineProps<{
    variant: "row" | "group" | "spend";
    value?: number;
    tip?: string;
    amountLeft?: string;
    windows?: { title: string; resets: string; value: number }[];
    left?: string;
    periods?: { value: string; label: string }[];
    sentence?: string;
}>();

const period = defineModel<string>("period", { default: "" });
</script>

<template>
    <SwitchCase :value="variant">
        <template #row><UsageMeterRow :value="value" :tip="tip" :amount-left="amountLeft" /></template>
        <template #group><UsageWindows :windows="windows" /></template>
        <template #spend><SpendSummary v-model:period="period" :left="left" :periods="periods" :sentence="sentence" /></template>
    </SwitchCase>
</template>
