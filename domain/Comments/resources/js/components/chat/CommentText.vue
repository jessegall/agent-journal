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
        look="plain"
        content-tag="p"
        :content-attributes="{ 'data-comment-text': '' }"
        :button-attributes="{ 'data-comment-more': '' }"
    >
        <LinkedText :text="text" />
        <template #label="{ open }">
            {{ translate(open ? "comments.frontend.chat.less" : "comments.frontend.chat.more") }}
        </template>
    </FoldableText>
</template>
