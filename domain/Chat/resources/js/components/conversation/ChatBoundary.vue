<script setup lang="ts">
import Icon from "@components/icon/Icon.vue";
import Spinner from "@components/feedback/Spinner.vue";
import type { Icon as MarkIcon } from "@generated/types/core";

/**
 * A line across the whole chat with its words in the middle, where the chat was compacted: with a turning ring while
 * it goes on, and with its icon once it is done.
 */

// ----------[ Setup ]----------

defineProps<{
    text: string;
    isRunning: boolean;
    icon: MarkIcon;
}>();
</script>

<template>
    <div class="flex items-center gap-3 text-meta text-text-4" data-chat-boundary>
        <span class="h-px flex-1 bg-line" aria-hidden="true"></span>
        <span class="flex flex-none items-center gap-1.5">
            <Spinner v-if="isRunning" />
            <Icon v-else-if="icon === 'tick'" name="tick" :size="12" />
            {{ text }}
        </span>
        <span class="h-px flex-1 bg-line" aria-hidden="true"></span>
    </div>
</template>
