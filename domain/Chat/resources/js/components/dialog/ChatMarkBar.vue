<script setup lang="ts">
import Spinner from "@components/feedback/Spinner.vue";
import { dateTime } from "@shared/format";
import type { ChatMarkEntryData, MarkDialogData } from "@generated/types/chat";

/**
 * When a chat mark was written and by whom, with how the work it stands for is going.
 */

// ----------[ Setup ]----------

defineProps<{
    mark: ChatMarkEntryData;
    content: MarkDialogData;
}>();
</script>

<template>
    <div class="flex flex-none items-center gap-2 bg-hover px-4 py-2 text-small text-text-3">
        <time :datetime="mark.at" data-chat-mark-time>{{ dateTime(mark.at, true) }}</time>
        <span>{{ mark.author.name }}</span>
        <template v-if="content.status">
            <span class="ml-auto flex items-center gap-1.5" role="status" data-chat-mark-status>
                <template v-if="content.isRunning"><Spinner /></template>
                {{ content.status }}
            </span>
        </template>
    </div>
</template>
