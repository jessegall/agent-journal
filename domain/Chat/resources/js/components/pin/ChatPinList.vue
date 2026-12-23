<script setup lang="ts">
import CloseButton from "@components/button/CloseButton.vue";
import MenuGroup from "@components/menu/MenuGroup.vue";
import { translate } from "@shared/translate";
import ChatPinLink from "./ChatPinLink.vue";
import NewLabel from "./NewLabel.vue";
import { sourceLineOf } from "./pinWords";
import type { ChatPinData } from "@generated/types/chat";

/**
 * Every pin of a chat below each other with all its words, where it goes, who pinned it and when, whether it
 * is new to the viewer, and its cross.
 */

// ----------[ Setup ]----------

defineProps<{
    pins: ChatPinData[];
}>();

const emit = defineEmits<{
    open: [];
    close: [pin: ChatPinData, position: number];
}>();
</script>

<template>
    <MenuGroup :label="translate('chat.frontend.pins.label')" class="p-1 pb-1.5 text-field">
        <template v-for="(pin, position) in pins" :key="pin.key">
            <div class="flex items-center rounded-control" data-pin>
                <ChatPinLink
                    :pin="pin"
                    class="flex-1 items-start gap-[9px] rounded-control px-2 py-[7px]"
                    @click="emit('open')"
                >
                    <template #default="{ isNew }">
                        <span class="block min-w-0 flex-1 [overflow-wrap:anywhere]">
                            <span :class="{ 'font-medium': isNew }">{{ pin.text }}</span>
                            <span class="block text-small text-text-3">{{ sourceLineOf(pin, new Date()) }}</span>
                        </span>
                        <template v-if="isNew">
                            <NewLabel>{{ translate("chat.frontend.pins.new") }}</NewLabel>
                        </template>
                    </template>
                </ChatPinLink>
                <template v-if="pin.close">
                    <CloseButton
                        :label="translate('chat.frontend.pins.close', { text: pin.text })"
                        class="pointer-coarse:size-11"
                        data-pin-close
                        @click="emit('close', pin, position)"
                    />
                </template>
            </div>
        </template>
    </MenuGroup>
</template>
