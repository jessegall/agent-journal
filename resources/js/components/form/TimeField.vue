<script setup lang="ts">
import { computed, watch } from "vue";
import Field from "@components/form/Field.vue";
import Input from "@components/form/Input.vue";

/**
 * A date and time, picked and shown in the viewer's own time zone. Its value is sent with its offset; a text that is
 * no time, such as one an agent drafted, leaves it empty.
 */

// ----------[ Setup ]----------

defineProps<{
    label: string;
    hint?: string | null;
    error?: string;
}>();

const value = defineModel<string>({ default: "" });

// ----------[ Computed ]----------

const picked = computed({
    get: () => localTimeOf(value.value),
    set: (time: string) => {
        value.value = sentTimeOf(time);
    },
});

// ----------[ Watchers ]----------

watch(value, (given) => (value.value = sentTimeOf(given)), { immediate: true });

// ----------[ Methods ]----------

function sentTimeOf(time: string): string {
    const at = new Date(time);

    return Number.isNaN(at.getTime()) ? "" : at.toISOString().replace(/\.\d+Z$/, "+00:00");
}

function localTimeOf(time: string): string {
    if (time === "") return "";

    const at = new Date(time);
    at.setMinutes(at.getMinutes() - at.getTimezoneOffset());

    return at.toISOString().slice(0, "2026-12-24T09:00".length);
}
</script>

<template>
    <Field v-slot="{ id, describedBy, invalid }" :label="label" :hint="hint" :error="error">
        <Input :id="id" v-model="picked" type="datetime-local" :invalid="invalid" :aria-describedby="describedBy" />
    </Field>
</template>
