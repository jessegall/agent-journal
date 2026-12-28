<script setup lang="ts">
import { useShownPaths } from "@shared/shownPath";

/**
 * A command in a terminal, behind its prompt, with what it printed under it.
 */

// ----------[ Setup ]----------

defineProps<{
    command: string;
    output: string | null;
    emptyText: string;
}>();

// ----------[ Composables ]----------

const { shown } = useShownPaths();
</script>

<template>
    <div class="px-3 pt-2 pb-2.5 text-[11.5px] leading-[1.6] wrap-anywhere whitespace-pre-wrap">
        <p class="text-term-dim" data-command-line>$ {{ shown(command) }}</p>
        <pre
            class="font-[inherit] whitespace-pre-wrap"
            :class="output ? 'text-term-out' : 'text-term-dim'"
            data-command-output
            v-text="shown(output || emptyText)"
        />
    </div>
</template>
