<script setup lang="ts">
import { Link } from "@inertiajs/vue3";
import { computed } from "vue";
import ActorAvatar from "@components/icon/ActorAvatar.vue";
import DriverMark from "@components/icon/DriverMark.vue";
import Icon from "@components/icon/Icon.vue";
import { clockTime } from "@shared/format";
import { wordsOfLinked } from "@shared/linkedText";
import { translate } from "@shared/translate";
import type { CommentMomentData } from "@generated/types/comments";
import type { DriverMarkData } from "@generated/types/core";
import CommentText from "./CommentText.vue";

/**
 * A comment and its answer or the status of a comment waiting for an answer.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    at: string;
    href: string;
    mark: DriverMarkData | null;
    moment: CommentMomentData;
}>();

defineEmits<{
    open: [];
}>();

// ----------[ Computed ]----------

const comment = computed(() => props.moment.comment);
const answer = computed(() => props.moment.answer);

const commentWords = computed(() => wordsOfLinked(props.moment.comment.text));

const waitWord = computed(() =>
    props.moment.isResolved ? "comments.frontend.text.resolved" : "comments.frontend.chat.no_answer",
);
</script>

<template>
    <div class="grid min-w-0 gap-1.75" data-comment-answer>
        <template v-if="comment.quote">
            <p class="min-w-0 truncate leading-5 text-text-2" :title="comment.quote">
                <mark class="comment-quote px-0.5 py-px text-inherit">{{ comment.quote }}</mark>
            </p>
        </template>
        <p class="flex min-w-0 items-center gap-1.75 text-text-2">
            <ActorAvatar :name="comment.writerName" />
            <span class="max-w-1/2 shrink-0 truncate font-medium text-text">{{ comment.writerName }}</span>
            <template v-if="moment.isUserComment">
                <time class="ml-auto flex-none pl-2 text-small text-text-3 tabular-nums" :datetime="at">
                    {{ clockTime(at) }}
                </time>
            </template>
            <template v-else>
                <span class="min-w-0 truncate" :title="commentWords">{{ commentWords }}</span>
            </template>
        </p>
        <template v-if="moment.isUserComment">
            <CommentText :text="comment.text" />
        </template>
        <div class="flex min-w-0 items-center gap-1.75">
            <template v-if="answer">
                <template v-if="!moment.isUserComment && mark">
                    <span class="grid size-4.5 flex-none place-items-center" aria-hidden="true">
                        <DriverMark :mark="mark" :size="16" />
                    </span>
                </template>
                <template v-else>
                    <ActorAvatar :name="answer.writerName" />
                </template>
                <span class="min-w-0 truncate font-medium">{{ answer.writerName }}</span>
            </template>
            <template v-else>
                <p class="text-small text-text-3" data-comment-no-answer>
                    {{ translate(waitWord) }}
                </p>
            </template>
            <template v-if="!moment.isUserComment">
                <time class="ml-auto flex-none pl-2 text-small text-text-3 tabular-nums" :datetime="at">
                    {{ clockTime(at) }}
                </time>
            </template>
            <Link
                :href="href"
                preserve-scroll
                preserve-state
                class="-my-0.75 -mr-1.5 flex h-6 flex-none items-center gap-0.75 rounded-control pr-1 pl-1.75 text-small text-text-2 hover:bg-hover hover:text-text focus-visible:outline-2 focus-visible:outline-focus pointer-coarse:h-9"
                :class="{ 'ml-auto': moment.isUserComment }"
                data-comment-open
                @click="$emit('open')"
            >
                {{ translate("core.frontend.words.open") }}
                <Icon name="chevron" :size="12" />
            </Link>
        </div>
        <template v-if="answer">
            <CommentText :text="answer.text" />
        </template>
    </div>
</template>

<style>
.comment-quote {
    background: color-mix(in srgb, var(--tone-warn) 20%, transparent);
    box-shadow: 0 1.5px 0 color-mix(in srgb, var(--tone-warn) 65%, transparent);
}
</style>
