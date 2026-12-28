<script setup lang="ts">
import { computed, inject, ref } from "vue";
import CardTerminal from "@components/terminal/CardTerminal.vue";
import { useProcessLines } from "@shared/processProgress";
import { translate } from "@shared/translate";
import type { CommandCardData } from "@generated/types/chat";
import PrintedCommand from "../components/display/PrintedCommand.vue";
import { recordCardOpenKey } from "../components/display/recordCardOpen";

/**
 * What stands under a command's title on its card: a small terminal from edge to edge with the command and the end of
 * what it printed, which stays at its last line. It is as high while it is empty; in a window it fills the window. While
 * the card is open and the command runs, what it printed is read again, as no event brings it.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    card: CommandCardData;
}>();

defineOptions({
    inheritAttrs: false,
});

const OUTPUT_LABEL = translate("chat.frontend.dock.output");

// ----------[ Composables ]----------

const isOpen = inject(recordCardOpenKey, ref(false));

const output = useProcessLines(followedId, () => props.card.output);

// ----------[ Computed ]----------

const shownCard = computed(() => ({ ...props.card, output: output.value }));

// ----------[ Methods ]----------

function followedId(): string | null {
    return isOpen.value && props.card.isRunning ? (props.card.value?.processId ?? null) : null;
}
</script>

<template>
    <CardTerminal
        class="h-[190px] in-data-[card-window]:absolute in-data-[card-window]:inset-0 in-data-[card-window]:h-auto in-data-[card-window]:max-h-none"
        :content="shownCard.output"
        :label="OUTPUT_LABEL"
    >
        <PrintedCommand :card="shownCard" />
    </CardTerminal>
</template>
