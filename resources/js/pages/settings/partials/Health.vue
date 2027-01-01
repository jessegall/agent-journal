<script setup lang="ts">
import { computed } from "vue";
import AgentActivity from "@components/health/AgentActivity.vue";
import Icon from "@components/icon/Icon.vue";
import SettingsBand from "@components/settings/SettingsBand.vue";
import SettingsEmpty from "@components/settings/SettingsEmpty.vue";
import SettingsItem from "@components/settings/SettingsItem.vue";
import { clockTime, dayTime } from "@shared/format";
import { translate } from "@shared/translate";
import { useNow } from "@shared/useNow";
import HealthMeasureGroup from "./HealthMeasureGroup.vue";
import SolvedAlertList from "./SolvedAlertList.vue";
import { MEASURE_COLUMNS, HIDDEN_BESIDE_PANEL } from "./healthTones";
import type { AgentActivityData, HealthData } from "@/generated/types/core";

/**
 * The Health section: every measure of the journal by its state, the worst first, with its value, its limit and how it
 * went in the last hours, and below them the alerts that are over. A measure opens in the panel beside the section.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    healthMeasures: HealthData;
    agentActivity: AgentActivityData;
}>();

defineOptions({
    inheritAttrs: false,
});

// ----------[ Composables ]----------

const now = useNow();

// ----------[ Computed ]----------

const updated = computed(() => {
    const measuredAt = props.healthMeasures.measuredAt;

    if (measuredAt === null) return "";

    return translate("core.frontend.pages.settings.health.updated", { time: clockTime(measuredAt) });
});

const lastAlert = computed(() => {
    const [latest] = props.healthMeasures.solved;

    if (latest === undefined) return "";

    return translate("core.frontend.pages.settings.health.last_alert", { time: dayTime(latest.endedAt, now.value) });
});
</script>

<template>
    <section class="@container/health" data-health>
        <template v-if="!healthMeasures.measuredAt">
            <SettingsEmpty :title="translate('core.frontend.pages.settings.health.not_measured')" />
        </template>
        <template v-else>
            <template v-if="healthMeasures.isWell">
                <SettingsItem
                    :title="translate('core.frontend.pages.settings.health.all_fine')"
                    :line="lastAlert || null"
                    data-health-well
                >
                    <template #lead><Icon name="tick" :size="16" class="text-tone-good" /></template>
                    <time class="text-small text-text-3 tabular-nums">{{ updated }}</time>
                </SettingsItem>
            </template>
            <SettingsBand
                class="h-8 text-small font-medium text-text-3 max-[760px]:hidden!"
                :class="MEASURE_COLUMNS"
                aria-hidden="true"
            >
                <span>{{ translate("core.frontend.pages.settings.health.check") }}</span>
                <span class="text-right">{{ translate("core.frontend.pages.settings.health.now") }}</span>
                <span class="text-right" :class="HIDDEN_BESIDE_PANEL">
                    {{ translate("core.frontend.pages.settings.health.limit") }}
                </span>
                <span :class="HIDDEN_BESIDE_PANEL">
                    {{ translate("core.frontend.pages.settings.health.last_hours") }}
                </span>
                <span>
                    <template v-if="!healthMeasures.isWell">
                        {{ translate("core.frontend.pages.settings.health.since") }}
                    </template>
                </span>
            </SettingsBand>
            <template v-for="(group, index) in healthMeasures.groups" :key="group.state">
                <HealthMeasureGroup
                    :group="group"
                    :has-heading="!healthMeasures.isWell"
                    :updated="index === 0 ? updated : null"
                    :now="now"
                />
            </template>
            <template v-if="healthMeasures.solved.length > 0">
                <SolvedAlertList :alerts="healthMeasures.solved" :now="now" />
            </template>
        </template>
        <AgentActivity :activity="agentActivity" subject="health" />
    </section>
</template>
