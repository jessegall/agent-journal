<script setup lang="ts">
import ActorAvatar from "@components/icon/ActorAvatar.vue";
import LinkedText from "@components/text/LinkedText.vue";
import type { PanelCommentData } from "@generated/types/comments";
import { dayTime } from "@shared/format";

/**
 * What a comment says: who wrote it and when, and its text below that name; what stands between them goes in the slot. A
 * comment that just came in lights up for a moment.
 */

// ----------[ Setup ]----------

defineProps<{
    comment: PanelCommentData;
    isFresh?: boolean;
}>();
</script>

<template>
    <div class="grid grid-cols-[22px_1fr] gap-x-2 text-body" data-comment-words>
        <ActorAvatar :name="comment.authorName" class="size-5.5!" />
        <p class="flex min-w-0 items-center gap-2">
            <span class="min-w-0 truncate text-field font-medium text-text">{{ comment.authorName }}</span>
            <span class="flex-none text-small text-text-3">{{ dayTime(comment.time, new Date()) }}</span>
        </p>
        <div class="col-start-2 min-w-0">
            <slot />
            <p
                class="leading-normal whitespace-pre-line text-text [overflow-wrap:anywhere]"
                :class="{ 'fresh-words': isFresh }"
            >
                <LinkedText :text="comment.text" />
            </p>
        </div>
    </div>
</template>
