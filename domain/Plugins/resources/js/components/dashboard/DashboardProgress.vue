<script setup lang="ts">
import type { DashboardProgressBlockData } from "@generated/types/plugins";
import { translate } from "@shared/translate";
import { barWidth } from "@shared/chartScale";
import { numberText, shareText } from "../../composables/findingNumbers";
import DashboardLine from "./DashboardLine.vue";
import DashboardPart from "./DashboardPart.vue";
import DashboardSign from "./DashboardSign.vue";

/**
 * How much of each whole is done, as a bar with its share.
 */

// ----------[ Setup ]----------

defineProps<{
    block: DashboardProgressBlockData;
}>();
</script>

<template>
    <DashboardPart :title="block.title">
        <ul class="m-0 flex list-none flex-col p-0">
            <template v-for="(item, index) in block.items" :key="index">
                <DashboardLine
                    :opens="item.open"
                    columns="@max-xl:grid-cols-[minmax(0,1fr)_minmax(0,auto)_44px_16px] @max-xl:gap-x-2.5 @max-xl:gap-y-1.5 @max-xl:py-2 @xl:h-9 @xl:grid-cols-[minmax(0,2fr)_minmax(0,3fr)_minmax(0,auto)_44px_16px] @xl:gap-3"
                    data-dashboard-progress
                >
                    <span class="flex min-w-0 items-center gap-1.5 text-text">
                        <span class="truncate" :title="item.label">{{ item.label }}</span>
                        <DashboardSign :tone="item.tone" />
                    </span>
                    <span
                        aria-hidden="true"
                        class="h-1.5 overflow-hidden rounded-full bg-bar-track @max-xl:order-last @max-xl:col-span-full"
                    >
                        <span
                            class="block h-full rounded-full bg-progress"
                            :style="{ width: barWidth(Math.min(item.value, item.of), item.of) }"
                        />
                    </span>
                    <span class="truncate text-small text-text-3 tabular-nums">
                        {{
                            translate("plugins.frontend.dashboard.part_of", {
                                value: numberText(item.value),
                                total: numberText(item.of),
                            })
                        }}
                    </span>
                    <span class="text-right text-text tabular-nums">{{ shareText(item.value, item.of) }}</span>
                </DashboardLine>
            </template>
        </ul>
    </DashboardPart>
</template>
