<script setup lang="ts">
import { computed } from "vue";
import BaseButton from "@components/button/BaseButton.vue";
import { translate } from "@shared/translate";
import type { ChatTabData } from "@generated/types/chat";

/**
 * The number at the end of the tabs: how many open chats do not fit, with the mark of a chat that needs you among them.
 * It opens the list of chats.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    tabs: ChatTabData[];
}>();

const emit = defineEmits<{
    open: [anchor: HTMLElement];
}>();

// ----------[ Computed ]----------

const needsYou = computed(() => props.tabs.some((tab) => tab.isWaiting));
const label = computed(() => translate("chat.frontend.layout.hidden_tabs_button.label", { count: props.tabs.length }));

// ----------[ Methods ]----------

function open(event: MouseEvent): void {
    emit("open", event.currentTarget as HTMLElement);
}
</script>

<template>
    <BaseButton
        class="relative ml-0.5 inline-flex h-7 shrink-0 cursor-pointer items-center gap-1.5 rounded-lg px-2.5 text-field text-text-3 tabular-nums hover:bg-hover hover:text-text focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-focus"
        :aria-label="label"
        :title="label"
        aria-haspopup="listbox"
        data-hidden-tabs
        @click="open"
    >
        <span>+{{ tabs.length }}</span>
        <template v-if="needsYou">
            <span
                class="size-2 rounded-full bg-tone-warn"
                role="img"
                :aria-label="translate('chat.frontend.layout.hidden_tabs_button.needs_you')"
            />
        </template>
    </BaseButton>
</template>
