<script setup lang="ts">
import { ref } from "vue";
import { useCopy } from "@shared/useCopy";
import GhostButton from "@components/button/GhostButton.vue";
import SecondaryButton from "@components/button/SecondaryButton.vue";

/**
 * A command that holds a one-time code, hidden until Show, with Copy beside it, as a terminal line to paste into a
 * shell.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    command: string;
    showLabel: string;
    copyLabel: string;
    copiedLabel: string;
}>();

// ----------[ State ]----------

const isShown = ref(false);

// ----------[ Composables ]----------

const { outcome, copy } = useCopy();
</script>

<template>
    <div class="flex items-center gap-2 rounded-card border border-border bg-surface px-3 py-2" data-one-time-command>
        <code class="min-w-0 flex-1 truncate font-mono text-small text-text" data-command-text>
            {{ isShown ? command : "•".repeat(Math.min(command.length, 48)) }}
        </code>
        <template v-if="!isShown">
            <GhostButton size="small" data-command-show @click="isShown = true">{{ showLabel }}</GhostButton>
        </template>
        <SecondaryButton size="small" data-command-copy @click="copy(command)">
            {{ outcome === "copied" ? copiedLabel : copyLabel }}
        </SecondaryButton>
    </div>
</template>
