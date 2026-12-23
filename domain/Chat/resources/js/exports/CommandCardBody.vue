<script setup lang="ts">
import CardTerminal from "@components/terminal/CardTerminal.vue";
import { translate } from "@shared/translate";
import type { CommandCardData } from "@generated/types/chat";
import PrintedCommand from "../components/display/PrintedCommand.vue";

/**
 * What stands under a command's title on its card: a small terminal from edge to edge with the command and the end of
 * what it printed, which stays at its last line. It is as high while it is empty; in a window it fills the window.
 */

// ----------[ Setup ]----------

defineProps<{
    card: CommandCardData;
}>();

defineOptions({
    inheritAttrs: false,
});

const OUTPUT_LABEL = translate("chat.frontend.dock.output");
</script>

<template>
    <CardTerminal
        class="h-[190px] in-data-[card-window]:absolute in-data-[card-window]:inset-0 in-data-[card-window]:h-auto in-data-[card-window]:max-h-none"
        :content="card.output"
        :label="OUTPUT_LABEL"
    >
        <PrintedCommand :card="card" />
    </CardTerminal>
</template>
