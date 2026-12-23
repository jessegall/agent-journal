<script setup lang="ts">
import { computed } from "vue";
import ChoiceField from "@components/form/ChoiceField.vue";
import Field from "@components/form/Field.vue";
import Input from "@components/form/Input.vue";
import Select from "@components/form/Select.vue";
import UnitInput from "@components/form/UnitInput.vue";
import SegmentedControl from "@components/tabs/SegmentedControl.vue";
import { translate } from "@shared/translate";
import type { MissedTimes, RepeatData, RepeatKind } from "@generated/types/automation";
import NextTimes from "../components/form/NextTimes.vue";

/**
 * How the time of an automation comes back: the kind of repeat with what that kind needs, its last day, what happens
 * with missed times, and the next three times as the server works them out. A time that comes once shows only the
 * choice.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    localTime: string;
    timezone: string;
    errors?: Record<string, string>;
}>();

const repeat = defineModel<RepeatData>({ required: true });

const LAST_DAY_OF_EVERY_MONTH = 28;

const KINDS: { value: RepeatKind; label: string }[] = [
    { value: "once", label: translate("automation.frontend.repeat.kind.once") },
    { value: "every_day", label: translate("automation.frontend.repeat.kind.every_day") },
    { value: "weekdays", label: translate("automation.frontend.repeat.kind.weekdays") },
    { value: "chosen_days", label: translate("automation.frontend.repeat.kind.chosen_days") },
    { value: "every_month", label: translate("automation.frontend.repeat.kind.every_month") },
    { value: "hours", label: translate("automation.frontend.repeat.kind.hours") },
];

const MISSED_TIMES: { value: MissedTimes; label: string }[] = [
    { value: "only-last", label: translate("automation.frontend.repeat.missed_times_only_last") },
    { value: "every-one", label: translate("automation.frontend.repeat.missed_times_every_one") },
];

const DAYS = [1, 2, 3, 4, 5, 6, 7].map((day) => ({ value: String(day), label: weekdayName(day) }));

// ----------[ Computed ]----------

const trigger = computed(() => ({
    localTime: props.localTime,
    timezone: props.timezone,
    repeat: repeat.value,
}));

const kind = computed({
    get: () => repeat.value.kind,
    set: (chosen: RepeatKind) => change({ kind: chosen }),
});

const hours = computed({
    get: () => String(repeat.value.hours),
    set: (typed: string) => change({ hours: Number(typed) }),
});

const days = computed({
    get: () => repeat.value.days.map(String),
    set: (chosen: string[]) => change({ days: chosen.map(Number).sort() }),
});

const until = computed({
    get: () => repeat.value.until ?? "",
    set: (day: string) => change({ until: day || null }),
});

const missedTimes = computed({
    get: () => repeat.value.missedTimes,
    set: (chosen: MissedTimes) => change({ missedTimes: chosen }),
});

const monthHint = computed(() => {
    const day = Number(props.localTime.slice(8, 10));

    if (kind.value !== "every_month" || day <= LAST_DAY_OF_EVERY_MONTH) return null;

    return translate("automation.frontend.repeat.month_hint", { day });
});

// ----------[ Methods ]----------

function change(changed: Partial<RepeatData>): void {
    repeat.value = { ...repeat.value, ...changed };
}

function errorOf(field: keyof RepeatData): string | undefined {
    return props.errors?.[`trigger.repeat.${field}`];
}

/** The short name of a day of the week, from 1 for Monday, in the viewer's language. */
function weekdayName(day: number): string {
    const inFirstWeek = new Date(Date.UTC(2024, 0, day));

    return inFirstWeek.toLocaleDateString(undefined, { weekday: "short", timeZone: "UTC" });
}
</script>

<template>
    <div class="flex flex-col gap-3" data-repeat-fields>
        <Field
            v-slot="{ id, describedBy }"
            :label="translate('automation.frontend.repeat.label')"
            :hint="monthHint"
            :error="errorOf('kind')"
        >
            <Select :id="id" v-model="kind" :options="KINDS" :aria-describedby="describedBy" data-repeat-kind />
        </Field>
        <template v-if="kind === 'chosen_days'">
            <ChoiceField
                v-model="days"
                :label="translate('automation.frontend.repeat.days')"
                :options="DAYS"
                :error="errorOf('days')"
                data-repeat-days
            />
        </template>
        <template v-if="kind === 'hours'">
            <Field
                v-slot="{ id, describedBy, invalid }"
                :label="translate('automation.frontend.repeat.hours')"
                :error="errorOf('hours')"
            >
                <UnitInput
                    :id="id"
                    v-model="hours"
                    type="number"
                    min="1"
                    max="168"
                    :label="translate('automation.frontend.repeat.hours')"
                    :unit="translate('automation.frontend.repeat.hours_unit')"
                    :invalid="invalid"
                    :aria-describedby="describedBy"
                    data-repeat-hours
                />
            </Field>
        </template>
        <template v-if="kind !== 'once'">
            <Field
                v-slot="{ id, describedBy, invalid }"
                :label="translate('automation.frontend.repeat.until')"
                :hint="translate('automation.frontend.repeat.until_hint')"
                :error="errorOf('until')"
            >
                <Input
                    :id="id"
                    v-model="until"
                    type="date"
                    :invalid="invalid"
                    :aria-describedby="describedBy"
                    data-repeat-until
                />
            </Field>
            <Field
                v-slot="{ id }"
                :label="translate('automation.frontend.repeat.missed_times')"
                :hint="translate('automation.frontend.repeat.missed_times_hint')"
            >
                <SegmentedControl
                    :id="id"
                    v-model="missedTimes"
                    :label="translate('automation.frontend.repeat.missed_times')"
                    :items="MISSED_TIMES"
                    data-repeat-missed-times
                />
            </Field>
            <NextTimes :trigger="trigger" />
        </template>
    </div>
</template>
