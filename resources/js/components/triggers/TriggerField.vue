<script setup lang="ts">
import { router } from "@inertiajs/vue3";
import { computed, ref } from "vue";
import ChipInput from "@components/form/ChipInput.vue";
import Input from "@components/form/Input.vue";
import Select from "@components/form/Select.vue";
import Icon from "@components/icon/Icon.vue";
import { translate } from "@shared/translate";
import type { TriggerInputData } from "@generated/types/core";
import { writtenAs } from "./triggerDraft";

/**
 * One field of a trigger's form, drawn by its type.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    input: TriggerInputData;
    plurals?: { forms: string[] }[];
    error?: string;
    within?: string;
}>();

const value = defineModel<string | string[]>({ required: true });

const DEFAULT_CHOICE = "default";

// ----------[ State ]----------

const duplicate = ref("");
const showsForms = ref(false);

// ----------[ Computed ]----------

const words = computed(() => (Array.isArray(value.value) ? value.value : []));

const text = computed({
    get: () => (Array.isArray(value.value) ? "" : value.value),
    set: (typed: string) => (value.value = typed),
});

const offered = computed(() =>
    props.input.choices.filter((choice) => !choice.within || choice.within === props.within),
);

const options = computed(() =>
    offered.value.map((choice) => ({ value: choice.values.join(",") || DEFAULT_CHOICE, label: choice.label })),
);

const hasDefault = computed(() => props.input.choices.some((choice) => choice.values.length === 0));

const chosen = computed({
    get: () => words.value.join(",") || text.value || (hasDefault.value ? DEFAULT_CHOICE : null),
    set: (picked: string | null) => choose(picked ?? DEFAULT_CHOICE),
});

const forms = computed(() => (props.plurals ?? []).flatMap((plural) => plural.forms).join(", "));

// ----------[ Methods ]----------

function choose(picked: string): void {
    const values = picked === DEFAULT_CHOICE ? [] : picked.split(",");

    value.value = props.input.isList ? values : (values[0] ?? "");
}

function add(typed: string): void {
    const word = writtenAs(props.input, typed);
    const isThere = words.value.some((other) => other.toLowerCase() === word.toLowerCase());

    duplicate.value = isThere ? word : "";

    if (isThere) return;

    value.value = [...words.value, word];
    readForms();
}

function remove(position: number): void {
    duplicate.value = "";
    value.value = words.value.filter((_, at) => at !== position);
    readForms();
}

function toggleForms(): void {
    showsForms.value = !showsForms.value;
    readForms();
}

function readForms(): void {
    if (!showsForms.value) return;

    router.reload({ only: ["triggerPlurals"], data: { words: words.value }, preserveUrl: true });
}
</script>

<template>
    <div class="flex min-w-0 flex-col gap-1" :data-trigger-field="input.name">
        <span class="text-small text-text-3">{{ input.label }}</span>
        <template v-if="input.type === 'words'">
            <ChipInput
                :items="words"
                :label="input.label"
                :is-code="input.isCode"
                :invalid="Boolean(error) || duplicate !== ''"
                is-wide
                adds-on-comma
                @add="add"
                @remove="remove"
                @type="duplicate = ''"
            />
        </template>
        <template v-else-if="input.type === 'choice'">
            <Select v-model="chosen" :options="options" />
        </template>
        <template v-else>
            <Input v-model="text" :aria-label="input.label" :invalid="Boolean(error)" :class="{ 'font-mono': input.isCode }" />
        </template>
        <span v-if="duplicate" class="text-small text-danger">
            {{ translate("core.frontend.triggers.duplicate", { word: duplicate }) }}
        </span>
        <span v-else-if="error" class="text-small text-danger">{{ error }}</span>
        <template v-if="input.hasPlurals">
            <button type="button" class="flex items-center gap-1 text-small text-text-3" data-trigger-plurals @click="toggleForms">
                <Icon :name="showsForms ? 'caret' : 'chevron'" :size="12" />
                {{ translate("core.frontend.triggers.plurals") }}
            </button>
            <p v-if="showsForms" class="pl-4 text-small text-text-2">{{ forms }}</p>
        </template>
    </div>
</template>
