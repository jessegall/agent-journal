<script setup lang="ts">
import BaseButton from "@components/button/BaseButton.vue";
import DriverIcon from "@components/icon/DriverIcon.vue";
import IconTile from "@components/icon/IconTile.vue";
import { translate } from "@shared/translate";
import type { ElsewhereCardData, TerminalProgramData } from "@generated/types/core";

/**
 * The two cards of where a chat runs: your own terminal or elsewhere.
 */

// ----------[ Setup ]----------

defineProps<{
    terminals: readonly TerminalProgramData[];
    card: ElsewhereCardData;
}>();

const emit = defineEmits<{
    terminal: [];
    elsewhere: [];
}>();

const CARD =
    "grid flex-1 cursor-pointer justify-items-start gap-x-4 gap-y-1 rounded-button max-[760px]:grid-cols-[auto_1fr] max-[760px]:p-4 border border-border-2 p-5 text-left transition-colors duration-(--duration-hover) hover:bg-hover focus-visible:outline-2 focus-visible:outline-offset-1 focus-visible:outline-focus";
</script>

<template>
    <div class="flex gap-3 max-[760px]:flex-col" data-where-cards>
            <BaseButton :class="CARD" data-where-terminal @click="emit('terminal')">
                <span class="mb-3 flex gap-2 max-[760px]:row-span-2 max-[760px]:mb-0 max-[760px]:self-center">
                    <template v-for="terminal in terminals" :key="terminal.key">
                        <IconTile><DriverIcon :mark="terminal.mark" :size="18" /></IconTile>
                    </template>
                </span>
                <span class="text-field font-semibold text-text">
                    {{ translate("core.frontend.where.terminal") }}
                </span>
                <span class="text-small text-text-3">{{ translate("core.frontend.where.terminal_line") }}</span>
            </BaseButton>
            <BaseButton :class="CARD" data-where-elsewhere @click="emit('elsewhere')">
                <span class="mb-3 flex gap-2 max-[760px]:row-span-2 max-[760px]:mb-0 max-[760px]:self-center">
                    <IconTile icon="box" />
                    <IconTile icon="laptop" />
                </span>
                <span class="text-field font-semibold text-text">
                    {{ card.label }}
                </span>
                <span class="text-small text-text-3">{{ card.line }}</span>
            </BaseButton>
    </div>
</template>
