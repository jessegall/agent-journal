<script setup lang="ts">
import { usePoll } from "@inertiajs/vue3";
import { computed, inject, ref, watch } from "vue";
import CardTerminal from "@components/terminal/CardTerminal.vue";
import { AUTOMATIC, CAUSE_HEADER } from "@shared/automaticRequests";
import { translate } from "@shared/translate";
import type { CommandCardData } from "@generated/types/chat";
import PrintedCommand from "../components/display/PrintedCommand.vue";
import { useConversationHost } from "../conversationHost";
import { recordCardOpenKey } from "../components/display/recordCardOpen";

/**
 * What stands under a command's title on its card: a small terminal from edge to edge with the command and the end of
 * what it printed, which stays at its last line. It is as high while it is empty; in a window it fills the window. While
 * the card is open and the command runs, what it printed is read again, as no event tells of it.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    card: CommandCardData;
}>();

defineOptions({
    inheritAttrs: false,
});

const OUTPUT_LABEL = translate("chat.frontend.dock.output");
const READ_AGAIN_MILLISECONDS = 3000;

// ----------[ Composables ]----------

const isOpen = inject(recordCardOpenKey, ref(false));
const { nameOf } = useConversationHost();

const { start, stop } = usePoll(
    READ_AGAIN_MILLISECONDS,
    { only: [nameOf("dock"), nameOf("newestEntries")], headers: { [CAUSE_HEADER]: AUTOMATIC } },
    { autoStart: false, mode: "rest" },
);

// ----------[ Computed ]----------

const isFollowed = computed(() => isOpen.value && props.card.isRunning);

// ----------[ Watchers ]----------

watch(isFollowed, readWhileFollowed, { immediate: true });

// ----------[ Methods ]----------

function readWhileFollowed(): void {
    if (isFollowed.value) start();
    else stop();
}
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
