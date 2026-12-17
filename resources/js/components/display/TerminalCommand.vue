<script setup lang="ts">
import { useCopy } from "@shared/useCopy";
import { translate } from "@shared/translate";
import TerminalButton from "@components/button/TerminalButton.vue";
import Icon from "@components/icon/Icon.vue";

/**
 * A command to paste into a shell, shown in full in a small terminal window whose header holds Copy.
 */

// ----------[ Setup ]----------

defineProps<{
    command: string;
    copyLabel: string;
    copiedLabel: string;
}>();

// ----------[ Composables ]----------

const { outcome, copy } = useCopy();
</script>

<template>
    <div class="overflow-hidden rounded-card bg-term" data-terminal-command>
        <div class="flex items-center justify-between gap-2 border-b border-white/15 py-1 pr-1.5 pl-3">
            <span class="flex items-center gap-2 text-small text-term-text">
                <Icon name="term" :size="16" class="text-term-dim" />
                {{ translate("core.frontend.display.terminal_command.title") }}
            </span>
            <TerminalButton size="small" data-command-copy @click="copy(command)">
                {{ outcome === "copied" ? copiedLabel : copyLabel }}
            </TerminalButton>
        </div>
        <code
            class="block px-3 py-3 font-mono text-small leading-[1.6] break-all whitespace-pre-wrap text-term-text"
            data-command-text
            v-text="command"
        />
    </div>
</template>
