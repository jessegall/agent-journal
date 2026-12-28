<script setup lang="ts">
import { translate } from "@shared/translate";
import CopyButton from "@components/button/CopyButton.vue";
import Spinner from "@components/feedback/Spinner.vue";
import TerminalScreen from "@components/terminal/TerminalScreen.vue";
import TerminalWindow from "@components/terminal/TerminalWindow.vue";

/**
 * A command to paste into a shell, shown in full in a small terminal window whose header holds Copy. While it is
 * pending the window waits with a spinner in place of the command, and holds no Copy.
 */

// ----------[ Setup ]----------

defineProps<{
    command?: string;
    pending?: boolean;
}>();
</script>

<template>
    <TerminalWindow :title="translate('core.frontend.display.terminal_command.title')" data-terminal-command>
        <template #actions>
            <CopyButton v-if="command" :text="command" data-command-copy />
        </template>
        <TerminalScreen :content="command">
            <p v-if="pending" class="flex items-center gap-2 px-3 py-2" data-command-pending>
                <Spinner />
            </p>
            <code
                v-else-if="command"
                class="block px-3 py-2 break-all whitespace-pre-wrap"
                data-command-text
                v-text="command"
            />
        </TerminalScreen>
    </TerminalWindow>
</template>
