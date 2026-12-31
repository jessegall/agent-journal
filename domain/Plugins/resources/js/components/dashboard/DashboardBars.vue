<script setup lang="ts">
import { computed, ref } from "vue";
import { Link } from "@inertiajs/vue3";
import BaseButton from "@components/button/BaseButton.vue";
import Icon from "@components/icon/Icon.vue";
import type { DashboardBarsBlockData } from "@generated/types/plugins";
import { barWidth } from "@shared/chartScale";
import { translate } from "@shared/translate";
import { useDashboardLink } from "../../composables/dashboardLinks";
import { numberText } from "../../composables/findingNumbers";
import DashboardPart from "./DashboardPart.vue";

/**
 * Values beside each other as bars. Eight show at first, and the rest opens below them.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    block: DashboardBarsBlockData;
}>();

const SHOWN_FIRST = 8;

// ----------[ State ]----------

const isWhole = ref(false);

// ----------[ Composables ]----------

const linkTo = useDashboardLink();

// ----------[ Computed ]----------

const sorted = computed(() =>
    props.block.order === "given"
        ? props.block.items
        : [...props.block.items].sort((first, second) => second.value - first.value),
);

const longest = computed(() => Math.max(0, ...props.block.items.map((item) => item.value)));
const shown = computed(() => (isWhole.value ? sorted.value : sorted.value.slice(0, SHOWN_FIRST)));
const hidden = computed(() => sorted.value.slice(shown.value.length));
const hiddenTotal = computed(() => hidden.value.reduce((total, item) => total + item.value, 0));
</script>

<template>
    <DashboardPart :title="block.title">
        <ul class="m-0 flex list-none flex-col p-0">
            <template v-for="(item, index) in shown" :key="index">
                <li>
                    <component
                        :is="item.open === null ? 'div' : Link"
                        :href="item.open === null ? undefined : linkTo(item.open)"
                        class="-mx-2 grid items-center rounded-control px-2 text-body @max-xl:grid-cols-[minmax(0,1fr)_auto_16px] @max-xl:gap-x-2.5 @max-xl:gap-y-1.5 @max-xl:py-2 @xl:h-8 @xl:grid-cols-[minmax(0,2fr)_minmax(0,3fr)_auto_16px] @xl:gap-3"
                        :class="{
                            'hover:bg-hover focus-visible:outline-2 focus-visible:outline-focus': item.open !== null,
                        }"
                        data-dashboard-bar
                    >
                        <span class="flex min-w-0 items-baseline gap-2">
                            <span class="truncate text-text" :title="item.label">{{ item.label }}</span>
                            <template v-if="item.note !== null">
                                <span class="flex-none text-small text-text-3">{{ item.note }}</span>
                            </template>
                        </span>
                        <span aria-hidden="true" class="h-1.5 @max-xl:order-last @max-xl:col-span-full">
                            <span
                                class="block h-full min-w-1 rounded-r-full bg-progress/75"
                                :style="{ width: barWidth(Math.max(0, item.value), longest) }"
                            />
                        </span>
                        <span class="text-right text-text tabular-nums">{{ numberText(item.value) }}</span>
                        <span class="flex text-text-3">
                            <template v-if="item.open !== null"><Icon name="chevron" :size="14" /></template>
                        </span>
                    </component>
                </li>
            </template>
        </ul>
        <template v-if="hidden.length > 0">
            <BaseButton
                class="-mx-2 -mt-2 grid h-8 pointer-coarse:h-11 grid-cols-[minmax(0,1fr)_auto_16px] items-center gap-3 rounded-control px-2 text-left text-body text-text-2 hover:bg-hover"
                aria-expanded="false"
                data-dashboard-more
                @click="isWhole = true"
            >
                <span>{{ translate("plugins.frontend.dashboard.more", { count: numberText(hidden.length) }) }}</span>
                <span class="text-text tabular-nums">{{ numberText(hiddenTotal) }}</span>
                <Icon name="chevron-down" :size="14" class="text-text-3" />
            </BaseButton>
        </template>
    </DashboardPart>
</template>
