<script setup lang="ts">
import { Link } from "@inertiajs/vue3";
import ActorAvatar from "@components/icon/ActorAvatar.vue";
import DriverMark from "@components/icon/DriverMark.vue";
import Icon from "@components/icon/Icon.vue";
import { clockTime } from "@shared/format";
import { translate } from "@shared/translate";
import type { ChatEntryData } from "@generated/types/chat";
import type { CommentMomentData } from "@generated/types/comments";
import CommentText from "./CommentText.vue";

/**
 * A comment and its answer or the status of a comment waiting for an answer.
 */

// ----------[ Setup ]----------

defineProps<{
    entry: ChatEntryData;
    moment: CommentMomentData;
}>();

defineEmits<{
    open: [];
}>();
</script>

<template>
    <div class="grid min-w-0 gap-1.75" data-comment-answer>
        <p v-if="moment.comment.quote" class="min-w-0 truncate leading-5 text-text-2" :title="moment.comment.quote">
            <mark class="comment-quote px-0.5 py-px text-inherit">{{ moment.comment.quote }}</mark>
        </p>
        <p class="flex min-w-0 items-center gap-1.75 text-text-2">
            <ActorAvatar :name="moment.comment.writerName" />
            <span class="max-w-1/2 shrink-0 truncate font-medium text-text">{{ moment.comment.writerName }}</span>
            <time
                v-if="moment.isUserComment"
                class="ml-auto flex-none pl-2 text-small text-text-3 tabular-nums"
                :datetime="entry.at"
            >
                {{ clockTime(entry.at) }}
            </time>
            <span v-else class="min-w-0 truncate" :title="moment.comment.text">{{ moment.comment.text }}</span>
        </p>
        <CommentText v-if="moment.isUserComment" :text="moment.comment.text" />
        <div class="flex min-w-0 items-center gap-1.75">
            <template v-if="moment.answer">
                <template v-if="!moment.isUserComment && entry.author.mark">
                    <span class="grid size-4.5 flex-none place-items-center" aria-hidden="true">
                        <DriverMark :mark="entry.author.mark" :size="16" />
                    </span>
                </template>
                <ActorAvatar v-else :name="moment.answer.writerName" />
                <span class="min-w-0 truncate font-medium">{{ moment.answer.writerName }}</span>
            </template>
            <p v-else class="text-small text-text-3" data-comment-no-answer>
                {{ translate("comments.frontend.chat.no_answer") }}
            </p>
            <time
                v-if="!moment.isUserComment"
                class="ml-auto flex-none pl-2 text-small text-text-3 tabular-nums"
                :datetime="entry.at"
            >
                {{ clockTime(entry.at) }}
            </time>
            <Link
                :href="entry.href ?? moment.href"
                preserve-scroll
                preserve-state
                class="-my-0.75 -mr-1.5 flex h-6 flex-none items-center gap-0.75 rounded-control pr-1 pl-1.75 text-small text-text-2 hover:bg-hover hover:text-text focus-visible:outline-2 focus-visible:outline-focus pointer-coarse:h-9"
                :class="{ 'ml-auto': moment.isUserComment }"
                data-comment-open
                @click="$emit('open')"
            >
                {{ translate("comments.frontend.chat.open") }}
                <Icon name="chevron" :size="12" />
            </Link>
        </div>
        <CommentText v-if="moment.answer" :text="moment.answer.text" />
    </div>
</template>

<style>
.comment-quote {
    background: color-mix(in srgb, var(--tone-warn) 20%, transparent);
    box-shadow: 0 1.5px 0 color-mix(in srgb, var(--tone-warn) 65%, transparent);
}
</style>
