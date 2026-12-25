<script setup lang="ts">
import FoldableText from "@components/text/FoldableText.vue";
import LinkedText from "@components/text/LinkedText.vue";
import { translate } from "@shared/translate";

/** The words of a comment or answer, with a control to show the rest when they take more than three lines. */

// ----------[ Setup ]----------

defineProps<{
    text: string;
}>();
</script>

<template>
    <FoldableText
        :text="text"
        folded-class="line-clamp-3"
        content-tag="p"
        content-class="leading-[1.55] whitespace-pre-line [overflow-wrap:anywhere]"
        button-class="mt-1.75 -mb-0.75 -ml-0.75 flex h-6 items-center gap-1.25 justify-self-start rounded-control pr-1.5 pl-0.75 text-small text-text-3 hover:text-text focus-visible:outline-2 focus-visible:outline-focus pointer-coarse:h-9"
        :content-attributes="{ 'data-comment-text': '' }"
        :button-attributes="{ 'data-comment-more': '' }"
    >
        <LinkedText :text="text" />
        <template #label="{ open }">
            {{ translate(open ? "comments.frontend.chat.less" : "comments.frontend.chat.more") }}
        </template>
    </FoldableText>
</template>
