<script setup lang="ts">
import type { DashboardListBlockData } from "@generated/types/plugins";
import DashboardLine from "./DashboardLine.vue";
import DashboardSign from "./DashboardSign.vue";

/**
 * One line of a list: its sign, its title and its note, which stands below the title where there is little room.
 */

// ----------[ Setup ]----------

defineProps<{
    item: DashboardListBlockData["items"][number];
    hasSign: boolean;
}>();
</script>

<template>
    <DashboardLine
        :opens="item.open"
        :columns="[
            'min-h-9 gap-2.5 @max-xl:py-2.5',
            hasSign ? 'grid-cols-[14px_minmax(0,1fr)_16px]' : 'grid-cols-[minmax(0,1fr)_16px]',
        ]"
        data-dashboard-line
    >
        <template v-if="hasSign">
            <span class="flex"><DashboardSign :tone="item.tone" /></span>
        </template>
        <span class="flex min-w-0 gap-x-2.5 @max-xl:flex-col @xl:items-center @xl:justify-between">
            <span class="text-text @max-xl:wrap-anywhere @xl:truncate" :title="item.title">{{ item.title }}</span>
            <span class="flex-none text-small text-text-3 @max-xl:wrap-anywhere">{{ item.note }}</span>
        </span>
    </DashboardLine>
</template>
