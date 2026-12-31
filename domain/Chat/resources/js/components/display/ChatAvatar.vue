<script setup lang="ts">
import DriverMark from "@components/icon/DriverMark.vue";
import Icon from "@components/icon/Icon.vue";
import InitialsAvatar from "@components/icon/InitialsAvatar.vue";
import MarkFrame from "@components/icon/MarkFrame.vue";
import type { ChatAuthorData } from "@generated/types/chat";

/**
 * The author of a chat entry: an agent is a rounded square of 16 px holding its driver's mark, a user a circle of 18 px
 * with their initials, which takes the same room. Both start where the text does, as the conversation cuts off what
 * stands left of it.
 */

// ----------[ Setup ]----------

defineProps<{
    author: ChatAuthorData;
}>();
</script>

<template>
    <template v-if="author.mark">
        <MarkFrame>
            <DriverMark :mark="author.mark" :size="11" />
        </MarkFrame>
    </template>
    <template v-else-if="author.journalName && !author.isPerson">
        <MarkFrame>
            <Icon name="agents" :size="10" />
        </MarkFrame>
    </template>
    <template v-else>
        <InitialsAvatar
            :initials="author.initials"
            class="-mr-0.5 size-4.5 bg-chip text-[9px] font-semibold text-text-2"
        />
    </template>
</template>
