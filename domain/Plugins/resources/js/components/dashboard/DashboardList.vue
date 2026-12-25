<script setup lang="ts">
import type { DashboardListBlockData } from "@generated/types/plugins";
import DashboardLine from "./DashboardLine.vue";
import DashboardPart from "./DashboardPart.vue";
import DashboardSign from "./DashboardSign.vue";

/**
 * Lines with a title, a note and a sign; one that opens a page is a link.
 */

// ----------[ Setup ]----------

defineProps<{
    block: DashboardListBlockData;
}>();
</script>

<template>
    <DashboardPart :title="block.title">
        <ul class="m-0 flex list-none flex-col p-0 [&>li]:border-b [&>li]:border-line">
            <template v-for="(item, index) in block.items" :key="index">
                <DashboardLine
                    :opens="item.open"
                    columns="min-h-9 grid-cols-[14px_minmax(0,1fr)_minmax(0,auto)_16px] gap-2.5"
                    data-dashboard-line
                >
                    <span class="flex"><DashboardSign :tone="item.tone" /></span>
                    <span class="truncate text-text" :title="item.title">{{ item.title }}</span>
                    <span class="truncate text-small text-text-3">{{ item.note }}</span>
                </DashboardLine>
            </template>
        </ul>
    </DashboardPart>
</template>
