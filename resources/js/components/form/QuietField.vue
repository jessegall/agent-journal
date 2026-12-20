<script setup lang="ts">
import { ref, watch } from "vue";

/**
 * A few words that read as plain text until you point at them or write in them. What is written is given once you leave the
 * field.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    value: string;
    label: string;
    placeholder?: string;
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

function give(): void {
    if (words.value !== props.value) emit("change", words.value);
}
</script>

<template>
    <label class="flex flex-col gap-0.5 px-2 py-1">
        <span class="text-small text-text-3">{{ label }}</span>
        <textarea
            v-model="words"
            rows="1"
            :placeholder="placeholder"
            class="-mx-2 field-sizing-content resize-none rounded-control border border-transparent bg-transparent px-2 py-1 text-field text-text outline-none placeholder:text-text-4 hover:bg-hover focus:border-border-3 focus:bg-bg-2"
            data-quiet-field
            @blur="give"
        />
    </label>
</template>
