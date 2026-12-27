<script setup lang="ts">
import { computed } from "vue";
import type { ChatTabData } from "@generated/types/chat";
import { translate } from "@shared/translate";

/**
 * How many open chats are not shown, with a dot when one of them needs you.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    tabs: ChatTabData[];
}>();

// ----------[ Computed ]----------

const needsYou = computed(() => props.tabs.some((tab) => tab.isWaiting));
</script>

<template>
    <span class="flex-none tabular-nums">
        <slot>+{{ tabs.length }}</slot>
    </span>
    <template v-if="needsYou">
        <span
            class="size-2 flex-none rounded-full bg-tone-warn"
            role="img"
            :aria-label="translate('chat.frontend.layout.hidden_tabs_button.needs_you')"
        />
    </template>
</template>
