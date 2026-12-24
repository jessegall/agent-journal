<script setup lang="ts">
import { computed } from "vue";
import { Link } from "@inertiajs/vue3";
import Icon from "@components/icon/Icon.vue";
import type { DashboardNumberBlockData } from "@generated/types/plugins";
import { translate } from "@shared/translate";
import { useDashboardLink } from "../../composables/dashboardLinks";
import { dayText, largeNumberText } from "../../composables/dashboardValues";
import DashboardSign from "./DashboardSign.vue";

/**
 * One value with its label, and a note or the day it counts from. One that opens a page is a link.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    block: DashboardNumberBlockData;
}>();

// ----------[ Composables ]----------

const linkTo = useDashboardLink();

// ----------[ Computed ]----------

const shown = computed(() => {
    const value = props.block.value;

    if (value === null) return translate("plugins.frontend.dashboard.no_value");

    return typeof value === "number" ? largeNumberText(value) : value;
});

const note = computed(() => {
    if (props.block.note !== null) return props.block.note;
    if (props.block.since === null) return null;

    return translate("plugins.frontend.dashboard.since", { day: dayText(props.block.since) });
});
</script>

<template>
    <component
        :is="block.open === null ? 'div' : Link"
        :href="block.open === null ? undefined : linkTo(block.open)"
        class="flex min-w-0 flex-col gap-0.5"
        :class="{
            '-m-2 rounded-card p-2 hover:bg-hover focus-visible:outline-2 focus-visible:outline-focus':
                block.open !== null,
        }"
        data-dashboard-number
    >
        <span class="flex items-center gap-1.5 text-body text-text-2">
            <DashboardSign :tone="block.tone" />
            <span class="truncate">{{ block.label }}</span>
            <template v-if="block.open !== null"><Icon name="chevron" :size="12" /></template>
        </span>
        <span class="truncate text-[22px] leading-7 font-semibold text-text tabular-nums">{{ shown }}</span>
        <template v-if="note !== null">
            <span class="truncate text-small text-text-3">{{ note }}</span>
        </template>
    </component>
</template>
