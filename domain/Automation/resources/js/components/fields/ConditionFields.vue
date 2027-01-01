<script setup lang="ts">
import { ref, watch } from "vue";
import TriggerField from "@components/triggers/TriggerField.vue";
import { draftOf, rowOfDraft, type TriggerDraft } from "@components/triggers/triggerDraft";
import type { TriggerFormData, TriggerInputData } from "@generated/types/core";
import { useTriggerPlurals } from "../../composables/useTriggerPlurals";

/**
 * The fields of what an event asks, each changed where it stands.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    eventKey: string;
    inputs: TriggerInputData[];
    condition: Record<string, unknown>;
}>();

const emit = defineEmits<{
    change: [condition: Record<string, unknown>];
    type: [condition: Record<string, unknown>];
}>();

// ----------[ State ]----------

const draft = ref<TriggerDraft>(draftOf(form(), props.condition));

// ----------[ Composables ]----------

const { plurals, read } = useTriggerPlurals();

// ----------[ Watchers ]----------

watch(
    () => props.eventKey,
    () => (draft.value = draftOf(form(), props.condition)),
);

// ----------[ Methods ]----------

function form(): TriggerFormData {
    return { key: props.eventKey, inputs: props.inputs } as TriggerFormData;
}

function fill(input: TriggerInputData, value: string | string[]): void {
    draft.value[input.name] = value;

    const changed: Record<string, unknown> = {};
    const names = [input, ...props.inputs.filter((other) => other.dependsOn === input.name)];

    for (const dependent of names.slice(1)) draft.value[dependent.name] = dependent.isList ? [] : "";

    const row = rowOfDraft(form(), draft.value);

    for (const { name } of names) changed[name] = row[name] ?? null;

    if (input.type === "text" || input.type === "tokens") emit("type", changed);
    else emit("change", changed);
}
</script>

<template>
    <div class="flex w-full flex-col gap-3" data-automation-condition>
        <TriggerField
            v-for="input in inputs"
            :key="`${eventKey}-${input.name}`"
            :model-value="draft[input.name]"
            @update:model-value="fill(input, $event)"
            :input="input"
            :plurals="plurals[input.name]"
            @plurals="read(input.name, $event)"
            :within="input.dependsOn ? String(draft[input.dependsOn]) : undefined"
        />
    </div>
</template>
