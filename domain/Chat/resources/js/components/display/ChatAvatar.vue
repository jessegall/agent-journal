<script setup lang="ts">
import DriverMark from "@components/icon/DriverMark.vue";
import MarkFrame from "@components/icon/MarkFrame.vue";
import type { ChatAuthorData } from "@generated/types/chat";

/**
 * The author of a chat entry: an agent is a rounded square holding its driver's mark, a user a circle with their
 * initials. It is 16 px with an 11 px mark, beside the name that says who it is.
 */

// ----------[ Setup ]----------

defineProps<{
    author: ChatAuthorData;
}>();
</script>

<template>
    <MarkFrame :is-round="author.mark === null">
        <template v-if="author.mark">
            <DriverMark :mark="author.mark" :size="11" />
        </template>
        <template v-else>
            <span class="text-meta font-semibold text-text-2">{{ author.initials }}</span>
        </template>
    </MarkFrame>
</template>
