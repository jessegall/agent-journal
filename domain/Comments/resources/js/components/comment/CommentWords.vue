<script setup lang="ts">
import ActorAvatar from "@components/icon/ActorAvatar.vue";
import type { PanelCommentData } from "@generated/types/comments";
import { dayTime } from "@shared/format";

/**
 * What a comment says: who wrote it and when, and its text; what stands between them goes in the slot.
 */

// ----------[ Setup ]----------

defineProps<{
    comment: PanelCommentData;
}>();
</script>

<template>
    <div class="flex flex-col gap-1.5 text-field" data-comment-words>
        <header class="flex items-center gap-2">
            <ActorAvatar :name="comment.authorName" />
            <span class="min-w-0 truncate font-medium text-text">{{ comment.authorName }}</span>
            <span class="flex-none text-small text-text-3">{{ dayTime(comment.time, new Date()) }}</span>
        </header>
        <slot />
        <p class="whitespace-pre-line text-text [overflow-wrap:anywhere]" v-text="comment.text" />
    </div>
</template>
