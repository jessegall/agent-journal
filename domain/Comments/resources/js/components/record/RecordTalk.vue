<script setup lang="ts">
import { computed, ref, watch } from "vue";
import GhostButton from "@components/button/GhostButton.vue";
import type { PanelCommentData } from "@generated/types/comments";
import { translate } from "@shared/translate";
import type { CommentTalk } from "../../commentTalks";
import CommentAnswers from "../comment/CommentAnswers.vue";
import CommentField from "../comment/CommentField.vue";
import CommentQuote from "../comment/CommentQuote.vue";
import CommentWords from "../comment/CommentWords.vue";
import CommentDelivery from "./CommentDelivery.vue";

/**
 * A comment on a record with its answers, and below them Answer, Resolve and how far your newest one has come. Of many
 * answers it shows the last ones. A talk that was dealt with is quiet and can be opened again.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    talk: CommentTalk;
    isAnswering: boolean;
}>();

const emit = defineEmits<{
    answer: [];
    stop: [];
    resolve: [];
    reopen: [];
    show: [comment: PanelCommentData];
}>();

const draft = defineModel<string>("draft", { default: "" });

// ----------[ State ]----------

const freshKey = ref<string | null>(null);

// ----------[ Computed ]----------

const start = computed(() => props.talk.start);

const isSettled = computed(() => props.talk.start.isResolved);
const newest = computed(() => props.talk.answers.at(-1) ?? props.talk.start);

// ----------[ Watchers ]----------

watch(
    () => newest.value.key,
    (key) => (freshKey.value = key),
);
</script>

<template>
    <article
        class="grid gap-2.5 border-t border-line pt-3 pb-2 first-of-type:border-t-0 first-of-type:pt-1"
        :class="{ 'opacity-70': isSettled }"
        :data-talk="talk.key"
    >
        <CommentWords :comment="start">
            <template v-if="start.quote">
                <CommentQuote :words="start.quote" @show="emit('show', start)" />
            </template>
        </CommentWords>
        <template v-if="talk.answers.length > 0">
            <CommentAnswers class="pl-7.5" :answers="talk.answers" :fresh-key="freshKey" />
        </template>
        <template v-if="isAnswering">
            <CommentField
                v-model="draft"
                class="pb-1 pl-7.5"
                :href="start.replyHref ?? ''"
                :placeholder="translate('comments.frontend.text.write_answer')"
                :submit="translate('comments.frontend.text.answer')"
                starts-writing
                @sent="emit('stop')"
                @keydown.esc.stop="emit('stop')"
            >
                <GhostButton size="small" class="pointer-coarse:h-10" @click="emit('stop')">
                    {{ translate("core.frontend.words.cancel") }}
                </GhostButton>
            </CommentField>
        </template>
        <template v-else>
            <div class="flex min-h-7 flex-wrap items-center gap-0.5 pl-5.5" data-talk-actions>
                <template v-if="isSettled">
                    <GhostButton
                        size="small"
                        class="text-text-3! pointer-coarse:h-10"
                        data-talk-reopen
                        @click="emit('reopen')"
                    >
                        {{ translate("comments.frontend.section.open_again") }}
                    </GhostButton>
                </template>
                <template v-else>
                    <GhostButton
                        size="small"
                        class="text-text-3! pointer-coarse:h-10"
                        data-talk-answer
                        @click="emit('answer')"
                    >
                        {{ translate("comments.frontend.text.answer") }}
                    </GhostButton>
                    <GhostButton
                        size="small"
                        class="text-text-3! pointer-coarse:h-10"
                        data-talk-resolve
                        @click="emit('resolve')"
                    >
                        {{ translate("comments.frontend.panel.resolve") }}
                    </GhostButton>
                </template>
                <template v-if="newest.delivery">
                    <CommentDelivery class="ml-auto" :delivery="newest.delivery" />
                </template>
            </div>
        </template>
    </article>
</template>
