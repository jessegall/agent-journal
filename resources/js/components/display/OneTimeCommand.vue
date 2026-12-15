<script setup lang="ts">
import { useCopy } from "@shared/useCopy";
import SecondaryButton from "@components/button/SecondaryButton.vue";

/**
 * A command that holds a one-time code, shown in full and wrapped onto the next lines, with Copy beside it, as a
 * terminal line to paste into a shell.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    command: string;
    copyLabel: string;
    copiedLabel: string;
}>();

// ----------[ Composables ]----------

const { outcome, copy } = useCopy();
</script>

<template>
    <div class="flex items-start gap-2 rounded-card border border-border bg-surface px-3 py-2" data-one-time-command>
        <code
            class="min-w-0 flex-1 font-mono text-small break-all whitespace-pre-wrap text-text"
            data-command-text
            v-text="command"
        />
        <SecondaryButton size="small" data-command-copy @click="copy(command)">
            {{ outcome === "copied" ? copiedLabel : copyLabel }}
        </SecondaryButton>
    </div>
</template>
