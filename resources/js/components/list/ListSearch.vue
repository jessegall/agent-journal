<script setup lang="ts">
import { onBeforeUnmount, ref, watch } from "vue";
import Input from "@components/form/Input.vue";

/**
 * A list's search field, drawn in its page header's actions as on Skills: it starts with the words the page was read
 * with and notifies its page of the new words a moment after typing stops.
 */
const props = defineProps<{ label: string; words: string }>();
const emit = defineEmits<{ search: [words: string] }>();

const value = ref(props.words);
let timer: number | undefined;

watch(
    () => props.words,
    (words) => (value.value = words),
);
watch(value, (words) => {
    window.clearTimeout(timer);
    timer = window.setTimeout(() => {
        if (words !== props.words) emit("search", words);
    }, 300);
});
onBeforeUnmount(() => window.clearTimeout(timer));
</script>

<template>
    <Input
        v-model="value"
        type="search"
        :aria-label="label"
        :placeholder="label"
        autocomplete="off"
        class="w-50"
        data-list-search
    />
</template>
