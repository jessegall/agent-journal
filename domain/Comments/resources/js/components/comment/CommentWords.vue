<script setup lang="ts">
import ActorAvatar from "@components/icon/ActorAvatar.vue";
import RichText from "@components/text/RichText.vue";
import { dayTime } from "@shared/format";
import CommentText from "../chat/CommentText.vue";
import type { ShownComment } from "../../commentTalks";

/**
 * What a comment says: who wrote it and when, and its text below that name; what stands between them goes in the slot. A
 * comment that just came in lights up for a moment. A folding one shows only the first lines of a long text.
 */

// ----------[ Setup ]----------

defineProps<{
    comment: ShownComment;
    isFresh?: boolean;
    isFolding?: boolean;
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
            <template v-if="isFolding">
                <CommentText
                    :text="comment.text"
                    :html="comment.html"
                    class="text-text"
                    :class="{ 'fresh-words': isFresh }"
                />
            </template>
            <template v-else>
                <RichText :html="comment.html" class="text-text" :class="{ 'fresh-words': isFresh }" />
            </template>
        </div>
    </div>
</template>
