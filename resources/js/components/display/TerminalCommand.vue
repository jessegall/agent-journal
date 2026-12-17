<script setup lang="ts">
import { translate } from "@shared/translate";
import CopyButton from "@components/button/CopyButton.vue";
import TerminalScreen from "@components/terminal/TerminalScreen.vue";
import TerminalWindow from "@components/terminal/TerminalWindow.vue";

/**
 * A command to paste into a shell, shown in full in a small terminal window whose header holds Copy.
 */

// ----------[ Setup ]----------

defineProps<{
    command: string;
    copyLabel: string;
    copiedLabel: string;
}>();
</script>

<template>
    <TerminalWindow :title="translate('core.frontend.display.terminal_command.title')" data-terminal-command>
        <template #actions>
            <CopyButton :text="command" :copy-label="copyLabel" :copied-label="copiedLabel" data-command-copy />
        </template>
        <TerminalScreen :content="command">
            <code class="block px-3 py-2 break-all whitespace-pre-wrap" data-command-text v-text="command" />
        </TerminalScreen>
    </TerminalWindow>
</template>
