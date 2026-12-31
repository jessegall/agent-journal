<script setup lang="ts">
import NamingName from "@components/text/NamingName.vue";
import DriverMark from "@components/icon/DriverMark.vue";
import Icon from "@components/icon/Icon.vue";
import type { ChatTabData } from "@generated/types/chat";
import UnreadBadge from "../display/UnreadBadge.vue";

/**
 * The marks, name and unread count of a chat tab.
 */

// ----------[ Setup ]----------

defineProps<{
    tab: ChatTabData;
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
    <span class="min-w-0 truncate"><NamingName :is-naming="tab.isNaming" :name="tab.label" /></span>
    <UnreadBadge :count="tab.count" />
</template>
