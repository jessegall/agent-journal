<script setup lang="ts">
import { Link } from "@inertiajs/vue3";
import { computed, nextTick, onBeforeUnmount, ref, useTemplateRef, watch } from "vue";
import BaseButton from "@components/button/BaseButton.vue";
import Icon from "@components/icon/Icon.vue";
import { translate } from "@shared/translate";
import type { CommentMomentData } from "@generated/types/comments";
import CommentAnswers from "../comment/CommentAnswers.vue";
import CommentField from "../comment/CommentField.vue";
import CommentWords from "../comment/CommentWords.vue";

/**
 * A comment with its answers in a chat, and below them the field a reply is written in. The field is one quiet line until
 * it is opened, and stays in view when a keyboard opens; Escape closes it and keeps what was written. Who may not reply
 * gets no field.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    href: string;
    moment: CommentMomentData;
}>();

defineEmits<{
    open: [];
}>();

const LAST_REPLIES = 3;

// ----------[ State ]----------

const isWriting = ref(false);
const draft = ref("");
const freshKey = ref<string | null>(null);
const place = useTemplateRef<HTMLElement>("place");

// ----------[ Computed ]----------

const comment = computed(() => props.moment.comment);
const newestKey = computed(() => props.moment.replies.at(-1)?.key ?? null);

const stateWord = computed(() => {
    if (comment.value.isResolved) return "comments.frontend.text.resolved";

    return props.moment.replies.length === 0 ? "comments.frontend.chat.no_answer" : null;
});

// ----------[ Watchers ]----------

watch(newestKey, (key) => (freshKey.value = key));

watch(isWriting, (writing) => {
    if (writing) window.visualViewport?.addEventListener("resize", keepInView);
    else window.visualViewport?.removeEventListener("resize", keepInView);
});

// ----------[ Lifecycle ]----------

onBeforeUnmount(() => window.visualViewport?.removeEventListener("resize", keepInView));

// ----------[ Methods ]----------

function keepInView(): void {
    void nextTick(() => place.value?.scrollIntoView({ block: "nearest" }));
}
</script>

<template>
    <div class="grid min-w-0 gap-2.5" data-comment-talk>
        <template v-if="comment.quote">
            <p class="min-w-0 truncate leading-5 text-text-2" :title="comment.quote">
                <mark class="comment-quote px-0.5 py-px text-inherit">{{ comment.quote }}</mark>
            </p>
        </template>
        <CommentWords :comment="comment" is-folding />
        <template v-if="moment.replies.length > 0">
            <CommentAnswers
                class="pl-7.5"
                :answers="moment.replies"
                :fresh-key="freshKey"
                :last-shown="LAST_REPLIES"
                more-label="comments.frontend.chat.show_more"
                is-folding
            />
        </template>
        <div class="flex min-w-0 items-center gap-1.75">
            <template v-if="stateWord">
                <p class="text-small text-text-3" data-comment-state>{{ translate(stateWord) }}</p>
            </template>
            <Link
                :href="href"
                preserve-scroll
                preserve-state
                class="-my-0.75 -mr-1.5 ml-auto flex h-6 flex-none items-center gap-0.75 rounded-control pr-1 pl-1.75 text-small text-text-2 hover:bg-hover hover:text-text focus-visible:outline-2 focus-visible:outline-focus pointer-coarse:h-9"
                data-comment-open
                @click="$emit('open')"
            >
                {{ translate("core.frontend.words.open") }}
                <Icon name="chevron" :size="12" />
            </Link>
        </div>
        <template v-if="comment.replyHref">
            <div ref="place">
                <template v-if="isWriting">
                    <CommentField
                        v-model="draft"
                        :href="comment.replyHref"
                        :placeholder="translate('comments.frontend.text.write_answer')"
                        :submit="translate('comments.frontend.text.answer')"
                        starts-writing
                        is-lean
                        sends-on-enter
                        @sent="isWriting = false"
                        @keydown.esc.stop="isWriting = false"
                    />
                </template>
                <template v-else>
                    <BaseButton
                        class="flex h-9.5 w-full items-center rounded-field border border-line bg-bg px-2.5 text-left text-field text-text-3 hover:text-text focus-visible:outline-2 focus-visible:outline-focus pointer-coarse:h-11 pointer-coarse:text-[16px]"
                        data-comment-reply
                        @click="isWriting = true"
                    >
                        <span class="min-w-0 truncate">{{ draft || translate("comments.frontend.text.answer") }}</span>
                    </BaseButton>
                </template>
            </div>
        </template>
    </div>
</template>

<style>
.comment-quote {
    background: color-mix(in srgb, var(--tone-warn) 20%, transparent);
    box-shadow: 0 1.5px 0 color-mix(in srgb, var(--tone-warn) 65%, transparent);
}
</style>
