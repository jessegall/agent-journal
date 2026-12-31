<script setup lang="ts">
import { translate } from "@shared/translate";
import CopyButton from "@components/button/CopyButton.vue";
import Spinner from "@components/feedback/Spinner.vue";
import TerminalScreen from "@components/terminal/TerminalScreen.vue";
import TerminalWindow from "@components/terminal/TerminalWindow.vue";

/**
 * A command to paste into a shell, shown in full in a small terminal window whose header holds Copy. While it is
 * pending the window waits with a spinner in place of the command, and holds no Copy. A command on
 * one line stays on it and scrolls, however long it is.
 */

// ----------[ Setup ]----------

defineProps<{
    command?: string;
    pending?: boolean;
    isOneLine?: boolean;
}>();
</script>

<template>
    <TerminalWindow :title="translate('core.frontend.display.terminal_command.title')" data-terminal-command>
        <template #actions>
            <template v-if="command"><CopyButton :text="command" data-command-copy /></template>
        </template>
        <TerminalScreen :content="command">
            <template v-if="pending">
                <p class="flex items-center gap-2 px-3 py-2" data-command-pending>
                    <Spinner />
                </p>
            </template>
            <template v-else-if="command">
                <code
                    class="block px-3 py-2"
                    :class="isOneLine ? 'overflow-x-auto whitespace-pre' : 'break-all whitespace-pre-wrap'"
                    data-command-text
                    v-text="command"
                />
            </template>
        </TerminalScreen>
    </TerminalWindow>
</template>
