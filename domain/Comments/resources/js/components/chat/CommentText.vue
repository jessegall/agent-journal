<script setup lang="ts">
import FoldableText from "@components/text/FoldableText.vue";
import RichText from "@components/text/RichText.vue";
import { translate } from "@shared/translate";

/** The text of a comment in a chat, drawn as that of a message, folded once it takes more than three lines. */

// ----------[ Setup ]----------

defineProps<{
    text: string;
    html: string;
}>();
</script>

<template>
    <FoldableText
        :text="text"
        look="plain"
        :content-attributes="{ class: 'whitespace-normal!', 'data-comment-text': '' }"
        :button-attributes="{ 'data-comment-more': '' }"
    >
        <RichText :html="html" />
        <template #label="{ open }">
            {{ translate(open ? "comments.frontend.chat.less" : "comments.frontend.chat.more") }}
        </template>
    </FoldableText>
</template>
