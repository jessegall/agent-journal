<script setup lang="ts">
import { computed } from "vue";
import DriverMark from "@components/icon/DriverMark.vue";
import type { ChatAuthorData } from "@generated/types/chat";

/**
 * The author of a chat entry: an agent is a rounded square holding its driver's mark, a user a circle with their
 * initials. It is 16 px with an 11 px mark, beside the name that says who it is.
 */
const props = defineProps<{ author: ChatAuthorData }>();

const frame = computed(() =>
    props.author.mark === null ? "rounded-full border-border-3 bg-raised" : "rounded-badge border-border-2",
);
</script>

<template>
    <span aria-hidden="true" class="inline-flex size-4 shrink-0 items-center justify-center border" :class="frame">
        <template v-if="author.mark !== null">
            <DriverMark :mark="author.mark" :size="11" />
        </template>
        <template v-else>
            <span class="text-meta font-semibold text-text-2">{{ author.initials }}</span>
        </template>
    </span>
</template>
