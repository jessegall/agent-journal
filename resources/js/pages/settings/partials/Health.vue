<script setup lang="ts">
import { computed } from "vue";
import Icon from "@components/icon/Icon.vue";
import EmptyState from "@components/feedback/EmptyState.vue";
import { clockTime, dayTime } from "@shared/format";
import { translate } from "@shared/translate";
import { useNow } from "@shared/useNow";
import HealthMeasureGroup from "./HealthMeasureGroup.vue";
import SolvedAlertList from "./SolvedAlertList.vue";
import { MEASURE_COLUMNS, HIDDEN_BESIDE_PANEL } from "./healthTones";
import type { HealthData } from "@/generated/types/core";

/**
 * The Health section: every measure of the journal by its state, the worst first, with its value, its limit and how it
 * went in the last hours, and below them the alerts that are over. A measure opens in the panel beside the section.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    healthMeasures: HealthData;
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
    <section class="@container/health pb-4" data-health>
        <template v-if="!healthMeasures.measuredAt">
            <EmptyState :title="translate('core.frontend.pages.settings.health.not_measured')" />
        </template>
        <template v-else>
            <template v-if="healthMeasures.isWell">
                <div
                    class="flex h-14 items-center gap-2.5 border-b border-line px-8 text-small text-text-3 max-[760px]:px-4"
                    data-health-well
                >
                    <Icon name="tick" :size="16" class="text-tone-good" />
                    <span class="text-body font-medium text-text">
                        {{ translate("core.frontend.pages.settings.health.all_fine") }}
                    </span>
                    <span class="min-w-0 flex-1 truncate">{{ lastAlert }}</span>
                    <time class="tabular-nums">{{ updated }}</time>
                </div>
            </template>
            <div
                class="h-8 text-small font-medium text-text-3 max-[760px]:hidden!"
                :class="MEASURE_COLUMNS"
                aria-hidden="true"
            >
                <span class="pl-6.5">{{ translate("core.frontend.pages.settings.health.check") }}</span>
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
            </div>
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
    </section>
</template>
