<script setup lang="ts">
import { computed } from "vue";
import { calendarDaysBetween, shortMoment } from "@shared/format";
import { translate } from "@shared/translate";
import { useNow } from "@shared/useNow";
import type { ProjectDashboardData } from "@generated/types/plugins";
import PluginBand from "../PluginBand.vue";
import DashboardFailure from "./DashboardFailure.vue";
import DashboardRefresh from "./DashboardRefresh.vue";

/**
 * What is wrong with the dashboard shown: the newest try failed, or a check ended after it was made.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    dashboard: ProjectDashboardData;
}>();

// ----------[ Composables ]----------

const now = useNow();

// ----------[ Computed ]----------

const isBusy = computed(() => props.dashboard.busySince !== null);

const age = computed(() => {
    const { madeAt } = props.dashboard;
    const days = madeAt === null ? 0 : calendarDaysBetween(new Date(madeAt), now.value);

    return days > 0
        ? translate("plugins.frontend.dashboard.days_old", { count: days })
        : translate("plugins.frontend.dashboard.before_check");
});

const lastCheck = computed(() => {
    const at = props.dashboard.newerCheckAt;

    if (at === null) return "";

    return translate("plugins.frontend.dashboard.last_check", { time: shortMoment(at, now.value) });
});
</script>

<template>
    <template v-if="dashboard.failure && !isBusy">
        <div>
            <PluginBand
                icon="alert"
                tone="danger"
                :title="translate('plugins.frontend.dashboard.couldnt_load')"
                data-dashboard-failed
            >
                <template v-if="dashboard.refreshHref">
                    <DashboardRefresh
                        :href="dashboard.refreshHref"
                        :label="translate('plugins.frontend.dashboard.try_again')"
                    />
                </template>
            </PluginBand>
            <DashboardFailure :failure="dashboard.failure" />
        </div>
    </template>
    <template v-else-if="dashboard.newerCheckAt && !isBusy">
        <PluginBand icon="clock" tone="warn" :title="age" :detail="lastCheck" data-dashboard-old>
            <template v-if="dashboard.refreshHref">
                <DashboardRefresh :href="dashboard.refreshHref" />
            </template>
        </PluginBand>
    </template>
</template>
