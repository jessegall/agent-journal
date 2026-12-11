<script setup lang="ts">
import Button from "@components/button/Button.vue";
import { computed } from "vue";

const props = defineProps<{
    expanded?: boolean;
    marked?: boolean;
    appearance?: "row" | "card" | "step" | "log" | "heading";
    danger?: boolean;
}>();

/** A danger action reads in red, a marked one in full text, any other quietly. */
const tone = computed(() => {
    if (props.danger) {
        return "text-danger";
    }

    return props.marked ? "text-text" : "text-text-3";
});
</script>

<template>
    <Button
        variant="bare"
        :aria-expanded="expanded"
        class="inline-flex cursor-pointer items-center gap-2 rounded-control text-left focus-visible:outline-2 focus-visible:outline-focus disabled:opacity-45"
        :class="[
            {
                row: 'w-full px-3 py-1.5 hover:bg-hover',
                card: 'w-full rounded-field border border-border-2 px-2.5 py-1.5 hover:bg-hover',
                step: 'text-small',
                log: 'text-meta',
                heading: 'text-badge uppercase',
            }[appearance ?? 'row'],
            tone,
        ]"
        ><slot
    /></Button>
</template>
