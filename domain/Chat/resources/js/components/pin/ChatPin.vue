<script setup lang="ts">
import { computed } from "vue";
import CloseButton from "@components/button/CloseButton.vue";
import Tooltip from "@components/display/Tooltip.vue";
import { translate } from "@shared/translate";
import ChatPinLink from "./ChatPinLink.vue";
import { sourceLineOf } from "./pinWords";
import type { ChatPinData } from "@generated/types/chat";

/**
 * One pin in the line at the top of a chat: its words on one line, where they go while there is room, and the cross that
 * closes it for everyone. One that just arrived has a wash of colour that fades.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    pin: ChatPinData;
    hasArrived: boolean;
}>();

const emit = defineEmits<{
    close: [];
}>();

// ----------[ Computed ]----------

const about = computed(() => sourceLineOf(props.pin, new Date()));
</script>

<template>
    <div class="group/pin @container relative min-w-0 flex-1 border-line not-first:border-l" data-pin>
        <div class="flex h-full items-center">
            <template v-if="hasArrived">
                <span
                    :key="pin.pinnedAt"
                    class="chat-pin-arrive pointer-events-none absolute inset-0 bg-tone-work opacity-0"
                    data-pin-wash
                />
            </template>
            <Tooltip v-slot="{ describedBy }" :text="pin.text" :line="about" side="below" class="h-full min-w-0 flex-1">
                <ChatPinLink
                    :pin="pin"
                    :aria-describedby="describedBy"
                    class="h-full flex-1 items-center gap-[7px] pr-2 pl-3 group-first/pin:pl-4"
                >
                    <span class="min-w-0 truncate">{{ pin.text }}</span>
                    <span class="flex-none text-text-3 @max-[420px]:hidden" data-pin-source>{{ pin.source }}</span>
                </ChatPinLink>
            </Tooltip>
            <template v-if="pin.close">
                <CloseButton
                    :label="translate('chat.frontend.pins.close', { text: pin.text })"
                    data-pin-close
                    @click="emit('close')"
                />
            </template>
        </div>
    </div>
</template>

<style>
.chat-pin-arrive {
    animation: chat-pin-arrive 1.2s var(--ease-journal);
}

@keyframes chat-pin-arrive {
    from {
        opacity: 0.22;
    }
}

@media (prefers-reduced-motion: reduce) {
    .chat-pin-arrive {
        animation: none;
    }
}
</style>
