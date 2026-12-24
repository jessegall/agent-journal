<script setup lang="ts">
import { ref, watch } from "vue";

/**
 * Words of an automation that are changed where they stand, and saved once you leave them; Escape puts them back.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    value: string;
    label: string;
    isRequired?: boolean;
    maxlength?: number;
}>();

const emit = defineEmits<{
    change: [value: string];
}>();

// ----------[ State ]----------

const words = ref(props.value);

// ----------[ Watchers ]----------

watch(
    () => props.value,
    (value) => (words.value = value),
);

// ----------[ Methods ]----------

function save(): void {
    const isEmptied = props.isRequired && words.value.trim() === "";

    if (isEmptied) words.value = props.value;
    if (words.value !== props.value) emit("change", words.value);
}

function putBack(event: KeyboardEvent): void {
    words.value = props.value;
    (event.currentTarget as HTMLTextAreaElement).blur();
}
</script>

<template>
    <textarea
        v-model="words"
        rows="1"
        :aria-label="label"
        :maxlength="maxlength"
        class="block field-sizing-content w-full resize-none bg-transparent outline-none"
        @blur="save"
        @keydown.esc.stop="putBack"
    />
</template>
