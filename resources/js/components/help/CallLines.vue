<script setup lang="ts">
import CallLine from "@components/help/CallLine.vue";
import type { CallLine as Line } from "@components/help/toolCall";

/**
 * The lines of an example call or answer, which scroll sideways when they are long.
 */

// ----------[ Setup ]----------

defineProps<{
    lines: Line[];
}>();
</script>

<template>
    <div class="code-surface px-3.5 py-2.5 font-mono text-small leading-5 max-[760px]:px-4" tabindex="0">
        <template v-for="(line, at) in lines" :key="at">
            <CallLine :line="line" />
        </template>
    </div>
</template>
