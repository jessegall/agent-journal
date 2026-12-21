<script setup lang="ts">
import TerminalScreen from "@components/terminal/TerminalScreen.vue";
import { useShownPaths } from "@shared/shownPath";
import { translate } from "@shared/translate";
import type { CommandCardData } from "@generated/types/chat";

/**
 * What stands under a command's title on its card: a small terminal from edge to edge with the command and the end of
 * what it printed, which stays at its last line. In a window it fills the window.
 */

// ----------[ Setup ]----------

defineProps<{
    card: CommandCardData;
}>();

defineOptions({
    inheritAttrs: false,
});

const OUTPUT_LABEL = translate("chat.frontend.dock.output");

// ----------[ Composables ]----------

const { shown } = useShownPaths();
</script>

<template>
    <TerminalScreen
        class="max-h-[190px] border-t border-line focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-focus in-data-[card-window]:absolute in-data-[card-window]:inset-0 in-data-[card-window]:max-h-none"
        :content="card.output"
        tabindex="0"
        role="region"
        :aria-label="OUTPUT_LABEL"
    >
        <div class="px-3 pt-2 pb-2.5 text-[11.5px] leading-[1.6] wrap-anywhere whitespace-pre-wrap">
            <p class="text-term-dim" data-command-line>$ {{ shown(card.command) }}</p>
            <pre
                class="font-[inherit] whitespace-pre-wrap"
                :class="card.output ? 'text-term-out' : 'text-term-dim'"
                data-command-output
                v-text="shown(card.output || card.emptyText)"
            />
        </div>
    </TerminalScreen>
</template>
