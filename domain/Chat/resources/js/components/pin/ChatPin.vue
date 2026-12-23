<script setup lang="ts">
import { computed } from "vue";
import CloseButton from "@components/button/CloseButton.vue";
import Tooltip from "@components/display/Tooltip.vue";
import Icon from "@components/icon/Icon.vue";
import { translate } from "@shared/translate";
import ChatPinLink from "./ChatPinLink.vue";
import NewLabel from "./NewLabel.vue";
import { sourceLineOf } from "./pinWords";
import type { ChatPinData } from "@generated/types/chat";

/**
 * One pin in the line at the top of a chat: its words on one line, where they go while there is room, and the cross that
 * closes it for everyone. One the viewer did not open yet says New in place of its icon. One that just arrived has a
 * wash of colour that fades.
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
                    <template #icon="{ isNew }">
                        <template v-if="!isNew">
                            <Icon :name="pin.icon" :size="14" class="flex-none text-text-3" />
                        </template>
                        <Transition name="chat-pin-new">
                            <span v-if="isNew" class="grid flex-none grid-cols-[1fr]">
                                <span class="flex min-w-0 overflow-hidden">
                                    <NewLabel>{{ translate("chat.frontend.pins.new") }}</NewLabel>
                                </span>
                            </span>
                        </Transition>
                    </template>
                    <template #default="{ isNew }">
                        <span class="min-w-0 truncate leading-5" :class="{ 'font-medium': isNew }" data-pin-words>
                            {{ pin.text }}
                        </span>
                        <span class="flex-none leading-5 text-text-3 @max-[420px]:hidden" data-pin-source>
                            {{ pin.source }}
                        </span>
                    </template>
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

.chat-pin-new-leave-active {
    transition:
        grid-template-columns 180ms var(--ease-journal),
        margin-left 180ms var(--ease-journal),
        opacity 180ms var(--ease-journal);
}

/* Takes its gap along, so the words do not jump when it is gone. */
.chat-pin-new-leave-to {
    grid-template-columns: 0fr;
    margin-left: -7px;
    opacity: 0;
}

@media (prefers-reduced-motion: reduce) {
    .chat-pin-arrive {
        animation: none;
    }

    .chat-pin-new-leave-active {
        transition: none;
    }
}
</style>
