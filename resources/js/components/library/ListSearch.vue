<script setup lang="ts">
import { onBeforeUnmount, ref, watch } from "vue";
import Icon from "./Icon.vue";
import Input from "./Input.vue";

/**
 * A list's search field: it starts with the words the page was read with and notifies its page of the new words a
 * moment after typing stops.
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
    <div class="flex items-center gap-2 px-4 pb-3 text-text-3" data-list-search>
        <Icon name="search" size="md" />
        <Input
            v-model="value"
            type="search"
            :aria-label="label"
            :placeholder="label"
            autocomplete="off"
            class="flex-1"
        />
    </div>
</template>
