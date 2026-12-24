<script setup lang="ts">
import { computed } from "vue";
import Spinner from "@components/feedback/Spinner.vue";
import IconTile from "@components/icon/IconTile.vue";
import CenteredState from "@components/layout/CenteredState.vue";
import { runTime } from "@shared/format";
import { translate } from "@shared/translate";
import { useNow } from "@shared/useNow";
import type { ProjectDashboardData } from "@generated/types/plugins";
import DashboardRefresh from "./DashboardRefresh.vue";

/**
 * The page before there is a dashboard: how long the first one is being made, or a button that makes it.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    dashboard: ProjectDashboardData;
}>();

const SECOND = 1000;

// ----------[ Composables ]----------

const now = useNow(SECOND);

// ----------[ Computed ]----------

const waited = computed(() => {
    const since = props.dashboard.busySince;

    return since === null ? null : runTime(Math.max(0, now.value.getTime() - Date.parse(since)));
});
</script>

<template>
    <CenteredState class="h-full px-6 text-center" role="status" data-dashboard-none>
        <template v-if="waited !== null">
            <IconTile><Spinner size="md" /></IconTile>
            <p class="m-0 text-empty text-text">{{ translate("plugins.frontend.dashboard.making") }}</p>
            <p class="m-0 text-small text-text-3 tabular-nums">{{ waited }}</p>
        </template>
        <template v-else>
            <IconTile icon="layout" />
            <p class="m-0 text-empty text-text">{{ translate("plugins.frontend.dashboard.none") }}</p>
            <template v-if="dashboard.failure !== null">
                <p class="m-0 text-small text-danger-text" data-dashboard-failure>{{ dashboard.failure }}</p>
            </template>
            <template v-if="dashboard.refreshHref !== null">
                <DashboardRefresh :href="dashboard.refreshHref" />
            </template>
        </template>
    </CenteredState>
</template>
