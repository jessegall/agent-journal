<script setup lang="ts">
import { computed } from "vue";
import type { AutomationLimitsData, RepeatData, RepeatType, TimeTriggerData } from "@generated/types/automation";
import { translate } from "@shared/translate";
import { ONCE, type DraftTrigger, type TriggerChange } from "../../composables/draftFields";
import { today, viewerZone, zoneChoices } from "../../timeZones";
import DaysChoice from "./DaysChoice.vue";
import FieldLine from "./FieldLine.vue";
import LineChoice from "./LineChoice.vue";
import LineInput from "./LineInput.vue";
import NextTimesLine from "./NextTimesLine.vue";

/**
 * The time of an automation: how it comes back, its day where that matters, its hour, its time zone, and the next three
 * times.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    trigger: DraftTrigger;
    limits: AutomationLimitsData;
}>();

const emit = defineEmits<{
    change: [trigger: TriggerChange];
    type: [trigger: TriggerChange];
}>();

const TYPES: RepeatType[] = ["once", "every_day", "weekdays", "chosen_days", "every_month", "hours", "minutes"];
const REPEATS = TYPES.map((value) => ({ value, label: translate(`automation.frontend.repeat.type.${value}`) }));
const DATE_LENGTH = "2026-12-24".length;

// ----------[ Computed ]----------

const repeat = computed<RepeatData>(() => ({ ...ONCE, ...props.trigger.repeat }));
const zone = computed(() => props.trigger.timezone ?? viewerZone());
const zones = computed(() => zoneChoices(zone.value));
const hasDay = computed(() => ["once", "every_month", "hours", "minutes"].includes(repeat.value.type));

const type = computed({
    get: () => repeat.value.type,
    set: (chosen: RepeatType) => emit("change", { repeat: { type: chosen } }),
});

const dayJoint = computed(() =>
    type.value === "once"
        ? translate("automation.frontend.draft.joint.on")
        : translate("automation.frontend.draft.joint.from"),
);

const day = computed({
    get: () => props.trigger.localTime?.slice(0, DATE_LENGTH) ?? "",
    set: (chosen: string) => changeTime(chosen, time.value),
});

const time = computed({
    get: () => props.trigger.localTime?.slice(DATE_LENGTH + 1) ?? "",
    set: (chosen: string) => changeTime(day.value, chosen),
});

const hours = computed({
    get: () => String(repeat.value.hours),
    set: (typed: string) => changeCount("hours", typed),
});

const minutes = computed({
    get: () => String(repeat.value.minutes),
    set: (typed: string) => changeCount("minutes", typed),
});

const whole = computed<TimeTriggerData | null>(() =>
    props.trigger.localTime === undefined
        ? null
        : { type: "time", localTime: props.trigger.localTime, timezone: zone.value, repeat: repeat.value },
);

// ----------[ Methods ]----------

function changeCount(unit: "hours" | "minutes", typed: string): void {
    const count = Number(typed);

    if (Number.isInteger(count) && count > 0) emit("type", { repeat: { [unit]: count } });
}

function changeTime(date: string, clock: string): void {
    const localTime = clock === "" ? null : `${date || today(zone.value)}T${clock}`;

    emit("type", { localTime, timezone: zone.value });
}
</script>

<template>
    <FieldLine is-branch>
        <LineChoice
            v-model="type"
            :options="REPEATS"
            :label="translate('automation.frontend.repeat.label')"
            data-repeat-type
        />
        <template v-if="type === 'chosen_days'">
            <DaysChoice
                :days="repeat.days"
                data-field="trigger.repeat.days"
                @change="emit('change', { repeat: { days: $event } })"
            />
        </template>
        <template v-if="type === 'hours'">
            <LineInput
                v-model.lazy="hours"
                type="number"
                min="1"
                :max="limits.hours"
                :label="translate('automation.frontend.repeat.hours')"
                class="w-14 text-center"
                data-repeat-hours
            />
        </template>
        <template v-if="type === 'minutes'">
            <LineInput
                v-model.lazy="minutes"
                type="number"
                :min="limits.minutesMinimum"
                :max="limits.minutes"
                :label="translate('automation.frontend.repeat.minutes')"
                class="w-14 text-center"
                data-repeat-minutes
            />
        </template>
        <template v-if="hasDay">
            <LineInput
                v-model="day"
                type="date"
                :joint="dayJoint"
                :label="translate('automation.frontend.draft.day')"
                data-automation-day
            />
        </template>
        <LineInput
            v-model="time"
            type="time"
            :joint="translate('automation.frontend.draft.joint.at')"
            :label="translate('automation.frontend.chat.time')"
            class="text-center"
            data-field="trigger.localTime"
        />
        <LineChoice
            :model-value="zone"
            :options="zones"
            :joint="translate('automation.frontend.draft.joint.in')"
            :label="translate('automation.frontend.chat.zone')"
            data-field="trigger.timezone"
            @update:model-value="emit('change', { timezone: $event })"
        />
    </FieldLine>
    <template v-if="whole">
        <NextTimesLine :trigger="whole" />
    </template>
</template>
