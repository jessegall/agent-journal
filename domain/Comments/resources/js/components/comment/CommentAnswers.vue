<script setup lang="ts">
import { computed, ref } from "vue";
import BaseButton from "@components/button/BaseButton.vue";
import type { PanelCommentData } from "@generated/types/comments";
import { translate, type TextKey } from "@shared/translate";
import CommentWords from "./CommentWords.vue";

/**
 * The answers to a comment, below it. Of a long talk only the last ones stand there, with a button that shows the rest.
 * Where it folds, each long answer shows only its first lines.
 */

// ----------[ Setup ]----------

const props = withDefaults(
    defineProps<{
        answers: PanelCommentData[];
        freshKey?: string | null;
        lastShown?: number;
        moreLabel?: TextKey;
        isFolding?: boolean;
    }>(),
    {
        freshKey: null,
        lastShown: 2,
        moreLabel: "comments.frontend.section.more_answers",
    },
);

const MOST_ANSWERS = 3;

// ----------[ State ]----------

const isWhole = ref(false);

// ----------[ Computed ]----------

const hiddenCount = computed(() =>
    isWhole.value || props.answers.length <= MOST_ANSWERS ? 0 : props.answers.length - props.lastShown,
);

const shown = computed(() => props.answers.slice(hiddenCount.value));
</script>

<template>
    <div class="grid gap-2.5" data-talk-answers>
        <template v-if="hiddenCount > 0">
            <BaseButton
                class="flex h-7 items-center rounded-control text-small text-text-3 hover:text-text focus-visible:outline-2 focus-visible:outline-focus pointer-coarse:h-10"
                data-more-answers
                @click="isWhole = true"
            >
                {{ translate(moreLabel, { count: hiddenCount }) }}
            </BaseButton>
        </template>
        <template v-for="comment in shown" :key="comment.key">
            <CommentWords :comment="comment" :is-fresh="comment.key === freshKey" :is-folding="isFolding" />
        </template>
    </div>
</template>
