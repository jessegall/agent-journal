<script setup lang="ts">
import type { DashboardFactsBlockData } from "@generated/types/plugins";
import { valueText } from "../../composables/dashboardValues";
import DashboardPart from "./DashboardPart.vue";

/**
 * Labels with their words, in two columns where there is room.
 */

// ----------[ Setup ]----------

defineProps<{
    block: DashboardFactsBlockData;
}>();
</script>

<template>
    <DashboardPart :title="block.title">
        <dl class="m-0 grid grid-cols-1 gap-x-10 gap-y-2 text-body @min-[700px]:grid-cols-2">
            <template v-for="(item, index) in block.items" :key="index">
                <div class="grid grid-cols-[104px_minmax(0,1fr)] gap-2" data-dashboard-fact>
                    <dt class="truncate text-text-3" :title="item.label">{{ item.label }}</dt>
                    <dd class="m-0 text-text [overflow-wrap:anywhere]" :class="{ 'font-mono': item.type === 'path' }">
                        {{ valueText(item.value, item.type) }}
                    </dd>
                </div>
            </template>
        </dl>
    </DashboardPart>
</template>
