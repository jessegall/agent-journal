<script setup lang="ts">
import { computed } from "vue";
import type { DashboardListBlockData } from "@generated/types/plugins";
import DashboardListItem from "./DashboardListItem.vue";
import DashboardPart from "./DashboardPart.vue";

/**
 * Lines with a title, a note and a sign; one that opens a page is a link. Without any sign there is no room kept for it.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    block: DashboardListBlockData;
}>();

// ----------[ Computed ]----------

const hasSigns = computed(() => props.block.items.some(({ tone }) => tone !== null && tone !== "neutral"));
</script>

<template>
    <DashboardPart :title="block.title">
        <ul class="m-0 flex list-none flex-col p-0 [&>li]:border-b [&>li]:border-line">
            <template v-for="(item, index) in block.items" :key="index">
                <DashboardListItem :item="item" :has-sign="hasSigns" />
            </template>
        </ul>
    </DashboardPart>
</template>
