<script setup lang="ts">
import BaseButton from "@components/button/BaseButton.vue";
import DriverIcon from "@components/icon/DriverIcon.vue";
import IconTile from "@components/icon/IconTile.vue";
import { translate } from "@shared/translate";
import type { NewChatTerminalData } from "@generated/types/chat";

/**
 * The first question of a new chat: whether it runs in your own terminal or elsewhere, as two cards.
 */

// ----------[ Setup ]----------

defineProps<{
    terminals: readonly NewChatTerminalData[];
}>();

const emit = defineEmits<{
    terminal: [];
    elsewhere: [];
}>();

const CARD =
    "flex flex-1 cursor-pointer flex-col items-start gap-1 rounded-button border border-border-2 p-5 text-left transition-colors duration-(--duration-hover) hover:bg-hover focus-visible:outline-2 focus-visible:outline-offset-1 focus-visible:outline-focus";
</script>

<template>
    <div class="flex flex-col gap-3">
        <h2 class="px-1 text-field font-semibold text-text">{{ translate("chat.frontend.new_chat.where") }}</h2>
        <div class="flex gap-4 max-[760px]:flex-col">
            <BaseButton :class="CARD" data-where-terminal @click="emit('terminal')">
                <span class="mb-3 flex gap-2">
                    <template v-for="terminal in terminals" :key="terminal.key">
                        <IconTile><DriverIcon :mark="terminal.mark" :size="18" /></IconTile>
                    </template>
                </span>
                <span class="text-field font-semibold text-text">
                    {{ translate("chat.frontend.new_chat.terminal") }}
                </span>
                <span class="text-small text-text-3">{{ translate("chat.frontend.new_chat.terminal_line") }}</span>
            </BaseButton>
            <BaseButton :class="CARD" data-where-elsewhere @click="emit('elsewhere')">
                <span class="mb-3 flex gap-2">
                    <IconTile icon="box" />
                    <IconTile icon="laptop" />
                </span>
                <span class="text-field font-semibold text-text">
                    {{ translate("chat.frontend.new_chat.elsewhere") }}
                </span>
                <span class="text-small text-text-3">{{ translate("chat.frontend.new_chat.elsewhere_line") }}</span>
            </BaseButton>
        </div>
    </div>
</template>
