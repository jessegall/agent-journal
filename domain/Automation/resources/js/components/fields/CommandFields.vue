<script setup lang="ts">
import { computed } from "vue";
import SecondaryButton from "@components/button/SecondaryButton.vue";
import Textarea from "@components/form/Textarea.vue";
import type { CreationOptionData } from "@generated/types/core";
import { translate } from "@shared/translate";
import { useCommandTrial } from "../../composables/useCommandTrial";
import type { DraftTrigger, TriggerChange } from "../../composables/draftFields";
import CheckOutput from "../history/CheckOutput.vue";
import LineChoice from "./LineChoice.vue";

/**
 * The command an automation waits for to fail: how often and where it runs, the command itself with what it does, and a
 * way to run it once now.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    trigger: DraftTrigger;
    targets: CreationOptionData[];
    place: string;
    limit: number;
}>();

const emit = defineEmits<{
    change: [trigger: TriggerChange];
    type: [trigger: TriggerChange];
}>();

const HOUR = 60;
const DAY = 24 * HOUR;
const INTERVALS = [5, 10, 15, 30, HOUR, 3 * HOUR, 6 * HOUR, 12 * HOUR, DAY, 0];

// ----------[ Composables ]----------

const trial = useCommandTrial(() => ({
    place: props.place,
    target: props.trigger.target ?? "",
    command: props.trigger.command ?? "",
}));

const { result, hasFailed, isRunning, ranAt } = trial;

// ----------[ Computed ]----------

const interval = computed({
    get: () => props.trigger.everyMinutes ?? 0,
    set: (minutes: number) => emit("change", { everyMinutes: minutes }),
});

const intervals = computed(() =>
    [...new Set([interval.value, ...INTERVALS])]
        .sort((first, second) => (first || Infinity) - (second || Infinity))
        .map((value) => ({ value, label: intervalLabel(value) })),
);

const target = computed({
    get: () => props.trigger.target ?? "",
    set: (chosen: string) => emit("change", { target: chosen }),
});

const command = computed({
    get: () => props.trigger.command ?? "",
    set: (typed: string) => emit("type", { command: typed || null, explanation: null }),
});

const canRun = computed(() => command.value.trim() !== "" && target.value !== "" && !isRunning.value);

const outcome = computed(() => {
    if (isRunning.value) return translate("automation.frontend.check.running");
    if (hasFailed.value) return translate("automation.frontend.check.could_not_run");
    if (result.value === null) return "";

    return `${translate(`automation.frontend.check.${result.value.status}`)} ${ranAt.value}`;
});

const outcomeTone = computed(() => {
    if (result.value?.status === "passing") return "text-tone-good";

    return hasFailed.value || result.value?.status === "failing" ? "text-danger-text" : "text-text-3";
});

// ----------[ Methods ]----------

function intervalLabel(minutes: number): string {
    if (minutes === 0) return translate("automation.frontend.check.hand");
    if (minutes % DAY === 0) return translate("automation.frontend.repeat.every_days", { count: minutes / DAY });
    if (minutes % HOUR === 0) return translate("automation.frontend.repeat.every_hours", { count: minutes / HOUR });

    return translate("automation.frontend.repeat.every_minutes", { count: minutes });
}
</script>

<template>
    <LineChoice
        v-model="interval"
        :options="intervals"
        :label="translate('automation.frontend.check.every')"
        data-check-interval
    />
    <LineChoice
        v-model="target"
        :options="targets"
        :joint="translate('automation.frontend.draft.joint.in')"
        :label="translate('automation.frontend.check.project')"
        data-field="trigger.target"
    />
    <div class="grid w-full min-w-0 gap-2 pt-1">
        <Textarea
            v-model="command"
            :rows="1"
            bare
            :aria-label="translate('automation.frontend.check.command')"
            :placeholder="translate('automation.frontend.check.command')"
            :maxlength="limit"
            spellcheck="false"
            class="field-sizing-content w-full rounded-lg border border-border-2 bg-bg-2! px-3 py-2.25 font-mono text-small! hover:border-border-3 focus-visible:border-focus pointer-coarse:text-[16px]!"
            data-field="trigger.command"
        />
        <template v-if="trigger.explanation">
            <p class="m-0 text-field text-text-3">{{ trigger.explanation }}</p>
        </template>
        <div class="flex flex-wrap items-center gap-2">
            <SecondaryButton size="touch" :disabled="!canRun" data-preview-check @click="trial.run">
                {{ translate("automation.frontend.check.run") }}
            </SecondaryButton>
            <template v-if="outcome">
                <span class="text-field tabular-nums" :class="outcomeTone" role="status">{{ outcome }}</span>
            </template>
        </div>
        <template v-if="result">
            <CheckOutput :output="result.output" :reason="result.reason" />
        </template>
    </div>
</template>
