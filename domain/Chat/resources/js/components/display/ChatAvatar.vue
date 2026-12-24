<script setup lang="ts">
import DriverMark from "@components/icon/DriverMark.vue";
import Icon from "@components/icon/Icon.vue";
import InitialsAvatar from "@components/icon/InitialsAvatar.vue";
import MarkFrame from "@components/icon/MarkFrame.vue";
import type { ChatAuthorData } from "@generated/types/chat";

/**
 * The author of a chat entry: an agent is a rounded square holding its driver's mark, a user a circle with their
 * initials. An agent of another journal has the mark of any agent. The square is 16 px with an 11 px mark; the circle is 18 px, so two wide letters fit, and takes the same
 * room beside the name that says who it is.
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
            class="-mx-px size-4.5 bg-chip text-[9px] font-semibold text-text-2"
        />
    </template>
</template>
