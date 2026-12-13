<script setup lang="ts">
import { computed } from "vue";

/** A list with headers is a bordered table; any other a grid of terms and values. */

// ----------[ Setup ]----------

const props = defineProps<{
    compact?: boolean;
    fixedTerms?: boolean;
    headers?: boolean;
}>();

// ----------[ Computed ]----------

const listClass = computed(() => {
    if (props.headers) {
        return "divide-y divide-line rounded-lg border border-line font-mono text-badge";
    }

    const columns = props.fixedTerms ? "grid-cols-[120px_minmax(0,1fr)]" : "grid-cols-[auto_minmax(0,1fr)]";
    const spacing = props.compact ? "gap-x-3 text-small" : "gap-x-4 text-field";

    return ["grid gap-y-1", columns, spacing];
});
</script>
<template>
    <dl :class="listClass"><slot /></dl>
</template>
