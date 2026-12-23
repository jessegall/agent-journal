<script setup lang="ts">
import { useHttp } from "@inertiajs/vue3";
import { ref, watch } from "vue";
import SecondaryButton from "@components/button/SecondaryButton.vue";
import Field from "@components/form/Field.vue";
import Input from "@components/form/Input.vue";
import Select from "@components/form/Select.vue";
import { preview } from "@generated/routes/automation_checks";
import type { CheckResultData } from "@generated/types/automation";
import type { CreationOptionData } from "@generated/types/core";
import CheckOutput from "@domain/automation/exports/CheckOutput.vue";
import { translate } from "@shared/translate";
import type { TriggerValues } from "./triggerValues";

/** The command, interval and project for a check, with an independent trial run. */

// ----------[ Types ]----------

type Unit = "hand" | "minutes" | "hours";

// ----------[ Setup ]----------

const props = defineProps<{
    place: string;
    targets: CreationOptionData[];
    errors: Record<string, string | undefined>;
}>();

const trigger = defineModel<TriggerValues>({ required: true });
const units = (["minutes", "hours", "hand"] as const).map((value) => ({
    value,
    label: translate(`automation.frontend.check.${value}`),
}));
const saved = trigger.value.everyMinutes;
const savedUnit: Unit = saved === 0 ? "hand" : saved % 60 === 0 ? "hours" : "minutes";
const request = useHttp<Record<string, never>, CheckResultData>({});

// ----------[ State ]----------

const unit = ref(savedUnit);
const amount = ref(String(savedUnit === "hours" ? saved / 60 : saved || 15));
const result = ref<CheckResultData | null>(null);
const failed = ref(false);

// ----------[ Watchers ]----------

watch(
    () => [trigger.value.command, trigger.value.target],
    () => {
        result.value = null;
        failed.value = false;
    },
);

// ----------[ Methods ]----------

function change(values: Partial<TriggerValues>): void {
    trigger.value = { ...trigger.value, ...values };
}

function interval(value: string, next: Unit): void {
    unit.value = next;
    amount.value = value;
    const count = Number(value);
    const minutes = Number.isInteger(count) && count > 0 ? count : -1;
    const everyMinutes = next === "hand" ? 0 : next === "hours" ? minutes * 60 : minutes;
    change({ everyMinutes });
}

async function run(): Promise<void> {
    const { target, command } = trigger.value;
    result.value = null;
    failed.value = false;

    const output = await request
        .transform(() => ({ place: props.place, target, command }))
        .post(preview().url)
        .catch(() => null);

    if (trigger.value.target === target && trigger.value.command === command) {
        result.value = output;
        failed.value = output === null;
    }
}
</script>

<template>
    <Field
        :model-value="trigger.command"
        :label="translate('automation.frontend.check.command')"
        :error="errors['trigger.command']"
        class="font-mono"
        :maxlength="4000"
        multiline
        data-check-command
        @update:model-value="change({ command: String($event), explanation: '' })"
    />
    <Field
        v-slot="{ id }"
        :label="translate('automation.frontend.check.every')"
        :error="errors['trigger.everyMinutes']"
    >
        <div class="flex items-center gap-2">
            <Input
                v-if="unit !== 'hand'"
                :model-value="amount"
                type="number"
                min="1"
                :aria-label="translate('automation.frontend.check.every')"
                class="w-24"
                data-check-interval
                @update:model-value="interval(String($event), unit)"
            />
            <Select
                :id="id"
                :model-value="unit"
                :options="units"
                @update:model-value="interval(amount, $event ?? 'hand')"
            />
        </div>
    </Field>
    <Field
        v-slot="{ id, invalid }"
        :label="translate('automation.frontend.check.project')"
        :error="errors['trigger.target']"
    >
        <Select
            :id="id"
            :model-value="trigger.target"
            :options="targets"
            :invalid="invalid"
            data-check-target
            @update:model-value="change({ target: $event ?? '' })"
        />
    </Field>
    <div class="grid justify-items-start gap-2">
        <SecondaryButton
            size="touch"
            :disabled="!trigger.command.trim() || !trigger.target || request.processing"
            data-preview-check
            @click="run"
        >
            {{ translate(request.processing ? "automation.frontend.check.running" : "automation.frontend.check.run") }}
        </SecondaryButton>
        <p v-if="failed" class="m-0 text-tone-warn" role="status">
            {{ translate("automation.frontend.check.could_not_run") }}
        </p>
        <div v-if="result" class="grid w-full min-w-0 gap-1" role="status">
            <p class="m-0 text-small">{{ translate(`automation.frontend.check.${result.status}`) }}</p>
            <CheckOutput :output="result.output" :reason="result.reason" />
        </div>
    </div>
</template>
