<script setup lang="ts">
import DriverMark from "@components/icon/DriverMark.vue";
import Icon from "@components/icon/Icon.vue";
import type { ChatTabData } from "@generated/types/chat";
import UnreadBadge from "../display/UnreadBadge.vue";

/**
 * What a chat's tab holds: its agent's mark, a pin when you pinned it, its name, how many messages you have not read,
 * what the slot gives, and a small arrow on the open chat's tab, which opens the list of chats.
 */

// ----------[ Setup ]----------

defineProps<{
    tab: ChatTabData;
    isOpen: boolean;
}>();
</script>

<template>
    <template v-if="tab.agent">
        <DriverMark :mark="tab.agent.mark" :size="12" :state="tab.displayStatus ?? undefined" />
    </template>
    <template v-else-if="!tab.closeUrl">
        <Icon name="plus" size="sm" class="text-text-3" />
    </template>
    <template v-if="tab.isPinned">
        <Icon name="pin" size="sm" class="text-text-3 max-[760px]:hidden" />
    </template>
    <span class="min-w-0 truncate">{{ tab.label }}</span>
    <UnreadBadge :count="tab.count" />
    <slot />
    <template v-if="isOpen">
        <Icon name="chevron-down" size="sm" class="text-text-3" />
    </template>
</template>
