<script setup lang="ts">
import { computed } from "vue";

/**
 * A list with headers is a bordered table; a stacked one puts each term above its value in a wide container and beside
 * it in a small one, for a column of facts; any other is a grid of terms and values.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    compact?: boolean;
    fixedTerms?: boolean;
    headers?: boolean;
    stacked?: boolean;
}>();

const STACKED_CLASS =
    "grid grid-cols-[108px_minmax(0,1fr)] gap-x-3 gap-y-2 text-field @3xl:grid-cols-1 @3xl:gap-y-px @3xl:[&_dd]:mb-2.5";

// ----------[ Computed ]----------

const listClass = computed(() => {
    if (props.headers) {
        return "divide-y divide-line rounded-lg border border-line font-mono text-badge";
    }

    if (props.stacked) return STACKED_CLASS;

    const columns = props.fixedTerms ? "grid-cols-[120px_minmax(0,1fr)]" : "grid-cols-[auto_minmax(0,1fr)]";
    const spacing = props.compact ? "gap-x-3 text-small" : "gap-x-4 text-field";

    return ["grid gap-y-1", columns, spacing];
});
</script>
<template>
    <dl :class="listClass"><slot /></dl>
</template>
