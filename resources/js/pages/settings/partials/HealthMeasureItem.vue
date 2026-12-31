<script setup lang="ts">
import { Link } from "@inertiajs/vue3";
import { computed } from "vue";
import ValueLine from "@components/display/ValueLine.vue";
import HealthMark from "@components/health/HealthMark.vue";
import SettingsBand from "@components/settings/SettingsBand.vue";
import { messageTime, span } from "@shared/format";
import { translate } from "@shared/translate";
import { MEASURE_COLUMNS, HIDDEN_BESIDE_PANEL, LINE_TONES, VALUE_COLORS } from "./healthTones";
import type { HealthMeasureData } from "@/generated/types/core";

/**
 * One measure of the journal's health in the list: its value beside its limit, how it went in the last hours, and since
 * when it is over or near that limit, with a mark for that. One that belongs to the alert above it stands indented on a
 * line from it.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    measure: HealthMeasureData;
    now: Date;
    closeHref: string;
    isFirstLed: boolean;
}>();

const TOP_MARGIN = 1.6;
const LIMIT_OF_NOTHING = 0.72;

// ----------[ Computed ]----------

const top = computed(() => (props.measure.limitPoint || LIMIT_OF_NOTHING) * TOP_MARGIN);
const threshold = computed(() => (props.measure.state === "near" ? props.measure.nearPoint : props.measure.limitPoint));
const lasted = computed(() => (props.measure.since === null ? "" : span(props.measure.since, props.now)));

const nameColumns = computed(() => {
    if (props.measure.isLed) return "grid-cols-[16px_16px_minmax(0,1fr)]";

    return props.measure.state === "fine" ? "grid-cols-1" : "grid-cols-[16px_minmax(0,1fr)]";
});

const until = computed(() => {
    if (props.measure.ignoredUntil === null) return null;

    return translate("core.frontend.pages.settings.health.until", {
        time: messageTime(props.measure.ignoredUntil, props.now),
    });
});

const since = computed(() => {
    if (until.value !== null) return until.value;

    return props.measure.since === null ? "" : `${messageTime(props.measure.since, props.now)} · ${lasted.value}`;
});

const lineLabel = computed(() =>
    translate("core.frontend.pages.settings.health.chart", {
        name: props.measure.name,
        value: props.measure.value,
        limit: props.measure.limit,
    }),
);
</script>

<template>
    <SettingsBand
        :as="Link"
        :href="measure.isOpen ? closeHref : measure.href"
        preserve-scroll
        preserve-state
        :aria-current="measure.isOpen ? 'true' : undefined"
        class="h-9.5 text-body hover:bg-hover focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-focus aria-[current=true]:bg-sel max-[760px]:h-12"
        :class="MEASURE_COLUMNS"
        data-health-measure
        :data-state="measure.state"
    >
        <span
            class="relative grid items-center gap-x-2.5"
            :class="nameColumns"
        >
            <template v-if="measure.isLed">
                <span
                    aria-hidden="true"
                    class="absolute bottom-1/2 left-1.75 w-6.75 rounded-bl-[5px] border-b border-l border-border-3"
                    :class="isFirstLed ? 'h-4.75 max-[760px]:h-6' : 'h-9.5 max-[760px]:h-12'"
                />
                <span class="col-span-2" />
            </template>
            <template v-else-if="measure.state !== 'fine'">
                <HealthMark :state="measure.state" />
            </template>
            <span class="min-w-0">
                <span class="block truncate text-text" :class="{ 'font-medium': measure.since && !measure.isLed }">
                    {{ measure.name }}
                </span>
                <span class="hidden truncate text-badge text-text-3 max-[760px]:block">{{ until ?? lasted }}</span>
            </span>
        </span>
        <span class="text-right leading-[1.2] tabular-nums max-[760px]:order-2">
            <span class="block" :class="VALUE_COLORS[measure.state]" data-health-value>{{ measure.value }}</span>
            <template v-if="measure.share">
                <span class="block truncate text-[11px] text-text-4">
                    {{ translate("core.frontend.pages.settings.health.journal_share", { value: measure.share }) }}
                </span>
            </template>
        </span>
        <span class="text-right text-small text-text-3 tabular-nums max-[760px]:hidden" :class="HIDDEN_BESIDE_PANEL">
            {{ measure.limit }}
        </span>
        <ValueLine
            class="h-6.5 max-[760px]:order-1"
            :class="HIDDEN_BESIDE_PANEL"
            :values="measure.points"
            :label="lineLabel"
            :top="top"
            :limit="measure.limitPoint"
            :threshold="threshold"
            :tone="LINE_TONES[measure.state]"
        />
        <span class="truncate text-small text-text-3 tabular-nums max-[760px]:hidden" data-health-since>
            {{ since }}
        </span>
    </SettingsBand>
</template>
