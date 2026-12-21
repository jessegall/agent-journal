<script setup lang="ts">
import { ref, useTemplateRef } from "vue";
import GhostButton from "@components/button/GhostButton.vue";
import Icon from "@components/icon/Icon.vue";
import { translate } from "@shared/translate";
import { useFoldedText } from "@shared/useFoldedText";

/** The words of a comment or answer, with a control to show the rest when they take more than three lines. */

// ----------[ Setup ]----------

const props = defineProps<{ text: string }>();

const FOLDED = "line-clamp-3";

// ----------[ State ]----------

const isOpen = ref(false);
const words = useTemplateRef<HTMLElement>("words");

// ----------[ Composables ]----------

const { isLong } = useFoldedText(words, () => props.text, FOLDED);
</script>

<template>
    <p
        ref="words"
        class="leading-[1.55] whitespace-pre-line [overflow-wrap:anywhere]"
        :class="{ [FOLDED]: !isOpen }"
        data-comment-text
    >
        {{ text }}
    </p>
    <GhostButton
        v-if="isLong"
        size="touch"
        class="justify-self-start"
        :aria-expanded="isOpen"
        data-comment-more
        @click="isOpen = !isOpen"
    >
        <Icon name="chevron-down" :size="12" :class="{ 'rotate-180': isOpen }" />
        {{ translate(isOpen ? "comments.frontend.chat.less" : "comments.frontend.chat.more") }}
    </GhostButton>
</template>
