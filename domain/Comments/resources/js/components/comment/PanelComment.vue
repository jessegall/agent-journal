<script setup lang="ts">
import GhostButton from "@components/button/GhostButton.vue";
import ActorAvatar from "@components/icon/ActorAvatar.vue";
import type { PanelCommentData } from "@generated/types/comments";
import { dayTime } from "@shared/format";
import { translate } from "@shared/translate";
import CommentQuote from "./CommentQuote.vue";

/**
 * One comment beside a text: who wrote it, the words it is about and what it says, with Reply and Resolve while you point at
 * it.
 */

// ----------[ Setup ]----------

defineProps<{
    comment: PanelCommentData;
}>();

const emit = defineEmits<{
    show: [words: string];
    point: [words: string | null];
    reply: [];
    resolve: [];
}>();
</script>

<template>
    <article
        class="group flex flex-col gap-1.5 rounded-field p-2 text-field hover:bg-hover"
        :class="{ 'ml-6.5': !comment.replyHref }"
        data-panel-comment
        @mouseenter="emit('point', comment.quote)"
        @mouseleave="emit('point', null)"
    >
        <header class="flex items-center gap-2">
            <ActorAvatar :name="comment.authorName" />
            <span class="min-w-0 truncate font-medium text-text">{{ comment.authorName }}</span>
            <span class="flex-none text-small text-text-3">{{ dayTime(comment.time, new Date()) }}</span>
        </header>
        <template v-if="comment.quote">
            <CommentQuote :words="comment.quote" @show="emit('show', comment.quote)" />
        </template>
        <p class="whitespace-pre-line text-text [overflow-wrap:anywhere]" v-text="comment.text" />
        <template v-if="comment.replyHref">
            <footer class="-ml-2 hidden gap-1 group-focus-within:flex group-hover:flex pointer-coarse:flex">
                <GhostButton size="small" @click="emit('reply')">
                    {{ translate("comments.frontend.panel.reply") }}
                </GhostButton>
                <GhostButton size="small" @click="emit('resolve')">
                    {{ translate("comments.frontend.panel.resolve") }}
                </GhostButton>
            </footer>
        </template>
    </article>
</template>
