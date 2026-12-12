<script setup lang="ts">
import { ref } from "vue";
import Button from "@components/button/Button.vue";

/**
 * A command that holds a one-time code, hidden until Show, with Copy beside it, as a terminal line to paste into a
 * shell.
 */
const props = defineProps<{ command: string; showLabel: string; copyLabel: string; copiedLabel: string }>();
const isShown = ref(false);
const isCopied = ref(false);

async function copy(): Promise<void> {
    await navigator.clipboard.writeText(props.command);
    isCopied.value = true;
}
</script>

<template>
    <div class="flex items-center gap-2 rounded-card border border-border bg-surface px-3 py-2" data-one-time-command>
        <code class="min-w-0 flex-1 truncate font-mono text-small text-text" data-command-text>
            {{ isShown ? command : "•".repeat(Math.min(command.length, 48)) }}
        </code>
        <template v-if="!isShown">
            <Button variant="ghost" size="sm" data-command-show @click="isShown = true">{{ showLabel }}</Button>
        </template>
        <Button variant="bordered" size="sm" data-command-copy @click="copy">{{ isCopied ? copiedLabel : copyLabel }}</Button>
    </div>
</template>
