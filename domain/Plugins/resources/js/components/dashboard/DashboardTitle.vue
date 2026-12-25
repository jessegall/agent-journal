<script setup lang="ts">
import type { DashboardButtonBlockData } from "@generated/types/plugins";
import DashboardButton from "./DashboardButton.vue";

/**
 * The title of a page of a dashboard with a line below it, and beside it the button that is the first block of the page.
 */

// ----------[ Setup ]----------

defineProps<{
    title: string;
    button: DashboardButtonBlockData | null;
}>();
</script>

<template>
    <div class="flex flex-wrap items-start justify-between gap-x-4 gap-y-3">
        <div class="flex min-w-0 flex-1 flex-col gap-1">
            <h1 class="m-0 text-[18px] leading-7 font-semibold wrap-anywhere text-text">{{ title }}</h1>
            <slot />
        </div>
        <template v-if="button"><DashboardButton :key="button.key" :block="button" /></template>
    </div>
</template>
