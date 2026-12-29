<script setup lang="ts">
import SecondaryButton from "@components/button/SecondaryButton.vue";
import IconText from "@components/text/IconText.vue";
import ChatDock from "../dock/ChatDock.vue";
import MissedReplies from "./MissedReplies.vue";
import type { PlacedReply } from "../../composables/useMissedReplies";
import type { ChatDockData, DockItemData } from "@generated/types/chat";

/**
 * What stands above the message box of a chat: the way to the replies the reader missed, or to the newest message for
 * one who scrolled away from it, and the cards in the dock.
 */

// ----------[ Setup ]----------

defineProps<{
    dock: ChatDockData;
    dockOverflow?: DockItemData[];
    missed: readonly PlacedReply[];
    hasMissedArrived: boolean;
    isBlank: boolean;
    isAtNewest: boolean;
    toNewestLabel: string;
}>();

const emit = defineEmits<{
    show: [id: string];
    newest: [];
    readAll: [];
    emptied: [];
}>();
</script>

<template>
    <template v-if="!isBlank && (!isAtNewest || missed.length > 0)">
        <div class="pointer-events-none absolute inset-x-0 bottom-full z-(--z-strip) mb-4 flex justify-center">
            <template v-if="missed.length > 0">
                <MissedReplies
                    :replies="missed"
                    :has-arrived="hasMissedArrived"
                    :is-at-newest="isAtNewest"
                    @show="emit('show', $event)"
                    @newest="emit('newest')"
                    @read-all="emit('readAll')"
                />
            </template>
            <template v-else>
                <SecondaryButton
                    size="small"
                    class="pointer-events-auto shadow-pop"
                    data-to-newest
                    @click="emit('newest')"
                >
                    <IconText icon="chevron-down" :text="toNewestLabel" />
                </SecondaryButton>
            </template>
        </div>
    </template>
    <ChatDock :key="dock.chatKey" :dock="dock" :overflow="dockOverflow" @emptied="emit('emptied')" />
</template>
