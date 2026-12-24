<script setup lang="ts">
import { computed, ref } from "vue";
import type { CatchUp, Limit, RepeatData } from "@generated/types/automation";
import { translate } from "@shared/translate";
import { ONCE, type DraftFields, type DraftChange } from "../../composables/draftFields";
import LimitLine from "./LimitLine.vue";
import LineChoice from "./LineChoice.vue";
import LineInput from "./LineInput.vue";

/**
 * What holds an automation back: how often it may run, and for a time that comes back what happens with the times that
 * were missed and its last day.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    fields: DraftFields;
}>();

const emit = defineEmits<{
    change: [fields: DraftChange];
}>();

const LIMITS: { value: Limit; label: string }[] = (["none", "hourly", "daily", "once"] as const).map((value) => ({
    value,
    label: translate(`automation.frontend.limit.${value}`),
}));

const MISSED_TIMES: { value: CatchUp; label: string }[] = [
    { value: "only-last", label: translate("automation.frontend.repeat.missed_times_only_last") },
    { value: "every-one", label: translate("automation.frontend.repeat.missed_times_every_one") },
];

const ENDS = [
    { value: "never", label: translate("automation.frontend.draft.never") },
    { value: "day", label: translate("automation.frontend.draft.on_day") },
];

// ----------[ State ]----------

const choosesDay = ref(false);

// ----------[ Computed ]----------

const repeat = computed<RepeatData>(() => ({ ...ONCE, ...props.fields.trigger?.repeat }));
const comesBack = computed(() => props.fields.trigger?.type === "time" && repeat.value.type !== "once");

const limit = computed({
    get: () => props.fields.limit ?? "none",
    set: (chosen: Limit) => emit("change", { limit: chosen }),
});

const missedTimes = computed({
    get: () => repeat.value.missedTimes,
    set: (chosen: CatchUp) => emit("change", { trigger: { repeat: { missedTimes: chosen } } }),
});

const until = computed({
    get: () => repeat.value.until ?? "",
    set: (day: string) => emit("change", { trigger: { repeat: { until: day || null } } }),
});

const ending = computed({
    get: () => (choosesDay.value || until.value !== "" ? "day" : "never"),
    set: (chosen: string) => {
        choosesDay.value = chosen === "day";

        if (chosen === "never") until.value = "";
    },
});
</script>

<template>
    <LimitLine :term="translate('automation.frontend.limit.label')">
        <LineChoice
            v-model="limit"
            :options="LIMITS"
            :label="translate('automation.frontend.limit.label')"
            is-bare
            class="mr-2"
            data-limit
        />
    </LimitLine>
    <template v-if="comesBack">
        <LimitLine :term="translate('automation.frontend.repeat.missed_times')">
            <LineChoice
                v-model="missedTimes"
                :options="MISSED_TIMES"
                :label="translate('automation.frontend.repeat.missed_times')"
                is-bare
                class="mr-2"
                data-repeat-missed-times
            />
        </LimitLine>
        <LimitLine :term="translate('automation.frontend.repeat.until')">
            <template v-if="ending === 'day'">
                <LineInput
                    v-model="until"
                    type="date"
                    :label="translate('automation.frontend.repeat.until')"
                    data-repeat-until
                />
            </template>
            <LineChoice
                v-model="ending"
                :options="ENDS"
                :label="translate('automation.frontend.repeat.until')"
                is-bare
                class="mr-2"
                data-repeat-ends
            />
        </LimitLine>
    </template>
</template>
