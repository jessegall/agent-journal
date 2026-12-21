<script setup lang="ts">
import ActionRow from "@components/layout/ActionBar.vue";
import PageActionButton from "@components/button/PageActionButton.vue";
import TerminalScreen from "@components/terminal/TerminalScreen.vue";
import { useShownPaths } from "@shared/shownPath";
import type { CommandCardData } from "@generated/types/chat";

/**
 * What stands under a command's title on its card: a small terminal with the command and the end of what it printed, and
 * Stop while it runs in the background.
 */

// ----------[ Setup ]----------

defineProps<{
    card: CommandCardData;
}>();

defineOptions({
    inheritAttrs: false,
});

// ----------[ Composables ]----------

const { shown } = useShownPaths();
</script>

<template>
    <TerminalScreen class="mx-3 mb-3 max-h-48 rounded-md" :content="card.output">
        <div class="flex flex-col gap-1 px-3 py-2 text-[11px] leading-[1.6]">
            <p class="flex min-w-0 gap-2 text-term-dim" :title="shown(card.command)">
                <span class="select-none" aria-hidden="true">$</span>
                <span class="min-w-0 truncate" data-command-line>{{ shown(card.command) }}</span>
            </p>
            <pre
                class="wrap-anywhere whitespace-pre-wrap"
                :class="card.output ? 'text-term-out' : 'text-term-dim'"
                data-command-output
                v-text="shown(card.output || card.emptyText)"
            />
        </div>
    </TerminalScreen>
    <template v-if="card.stop">
        <ActionRow><PageActionButton :action="card.stop" data-command-stop /></ActionRow>
    </template>
</template>
