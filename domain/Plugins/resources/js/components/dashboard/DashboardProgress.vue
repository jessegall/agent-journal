<script setup lang="ts">
import { Link } from "@inertiajs/vue3";
import Icon from "@components/icon/Icon.vue";
import type { DashboardProgressBlockData } from "@generated/types/plugins";
import { translate } from "@shared/translate";
import { useDashboardLink } from "../../composables/dashboardLinks";
import { barWidth, numberText, shareText } from "../../composables/findingNumbers";
import DashboardPart from "./DashboardPart.vue";
import DashboardSign from "./DashboardSign.vue";

/**
 * How much of each whole is done, as a bar with its share.
 */

// ----------[ Setup ]----------

defineProps<{
    block: DashboardProgressBlockData;
}>();

// ----------[ Composables ]----------

const linkTo = useDashboardLink();
</script>

<template>
    <DashboardPart :title="block.title">
        <ul class="m-0 flex list-none flex-col p-0">
            <template v-for="(item, index) in block.items" :key="index">
                <li>
                    <component
                        :is="item.open === null ? 'div' : Link"
                        :href="item.open === null ? undefined : linkTo(item.open)"
                        class="-mx-2 grid h-9 grid-cols-[minmax(0,2fr)_minmax(0,3fr)_minmax(0,auto)_44px_16px] items-center gap-3 rounded-control px-2 text-body"
                        :class="{
                            'hover:bg-hover focus-visible:outline-2 focus-visible:outline-focus': item.open !== null,
                        }"
                        data-dashboard-progress
                    >
                        <span class="flex min-w-0 items-center gap-1.5 text-text">
                            <span class="truncate" :title="item.label">{{ item.label }}</span>
                            <DashboardSign :tone="item.tone" />
                        </span>
                        <span aria-hidden="true" class="h-1.5 overflow-hidden rounded-full bg-bar-track">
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
                        <span class="flex text-text-3">
                            <template v-if="item.open !== null"><Icon name="chevron" :size="14" /></template>
                        </span>
                    </component>
                </li>
            </template>
        </ul>
    </DashboardPart>
</template>
