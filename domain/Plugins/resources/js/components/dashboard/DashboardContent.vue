<script setup lang="ts">
import { computed } from "vue";
import type { ProjectDashboardData } from "@generated/types/plugins";
import { provideDashboardLink } from "../../composables/dashboardLinks";
import DashboardBlocks from "./DashboardBlocks.vue";
import DashboardMadeAt from "./DashboardMadeAt.vue";
import DashboardNone from "./DashboardNone.vue";
import DashboardNotice from "./DashboardNotice.vue";
import DashboardPath from "./DashboardPath.vue";
import DashboardTitle from "./DashboardTitle.vue";

/**
 * The open page of a dashboard: the way back, its title, what is wrong with it and its blocks. When it was made stands below
 * the title in a panel, and on a phone.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    dashboard: ProjectDashboardData;
    isInPanel?: boolean;
}>();

// ----------[ Computed ]----------

const titleButton = computed(() => {
    const first = props.dashboard.blocks[0];

    return first?.type === "button" ? first : null;
});

const shownBlocks = computed(() => props.dashboard.blocks.slice(titleButton.value === null ? 0 : 1));

// ----------[ Lifecycle ]----------

provideDashboardLink(() => props.dashboard.href);
</script>

<template>
    <template v-if="!dashboard.title"><DashboardNone :dashboard="dashboard" /></template>
    <template v-else>
        <div
            class="flex flex-col gap-8 px-4 pb-10"
            :class="isInPanel ? 'pt-4' : 'pt-5 max-sm:pt-3.5 sm:px-6'"
            data-dashboard
        >
            <header class="flex flex-col gap-2">
                <template v-if="dashboard.parents.length > 0"><DashboardPath :parents="dashboard.parents" /></template>
                <DashboardTitle :title="dashboard.title" :button="titleButton">
                    <template v-if="dashboard.madeAt">
                        <DashboardMadeAt
                            :class="{ 'sm:hidden': !isInPanel }"
                            :at="dashboard.madeAt"
                            :is-old="dashboard.newerCheckAt !== null"
                        />
                    </template>
                </DashboardTitle>
            </header>
            <DashboardNotice :dashboard="dashboard" />
            <DashboardBlocks :blocks="shownBlocks" />
        </div>
    </template>
</template>
