<script setup lang="ts">
import GhostButton from "@components/button/GhostButton.vue";
import type { PanelCommentData } from "@generated/types/comments";
import { translate } from "@shared/translate";
import CommentQuote from "./CommentQuote.vue";
import CommentWords from "./CommentWords.vue";

/**
 * One comment beside a text: who wrote it, the words it is about and what it says, with Reply and Resolve while you point at
 * it.
 */

// ----------[ Setup ]----------

defineProps<{
    comment: PanelCommentData;
}>();

const emit = defineEmits<{
    show: [];
    point: [words: string | null];
    reply: [];
    resolve: [];
}>();
</script>

<template>
    <article
        class="group flex flex-col gap-1.5 rounded-field p-2 hover:bg-hover"
        :class="{ 'ml-6.5': !comment.replyHref }"
        data-panel-comment
        @mouseenter="emit('point', comment.quote)"
        @mouseleave="emit('point', null)"
    >
        <CommentWords :comment="comment">
            <template v-if="comment.quote">
                <CommentQuote :words="comment.quote" @show="emit('show')" />
            </template>
        </CommentWords>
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
