<script setup lang="ts">
import { computed } from "vue";
import { Link } from "@inertiajs/vue3";
import Icon from "@components/icon/Icon.vue";
import { translate } from "@shared/translate";
import type { CommentMomentData } from "@generated/types/comments";
import type { DriverMarkData } from "@generated/types/core";
import { openedKey } from "../../openComment";
import CommentAnswer from "./CommentAnswer.vue";

/**
 * Comments on a record in the conversation, with a link to the comment beside the chat.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    entries: {
        id: string;
        at: string;
        href: string | null;
        mark: DriverMarkData | null;
        moment: CommentMomentData;
    }[];
}>();

// ----------[ Computed ]----------

const firstMoment = computed(() => props.entries[0].moment);
const recordHref = computed(() => props.entries[0].href ?? firstMoment.value.href);
</script>

<template>
    <article
        class="comment-bubble relative mb-1.75 rounded-[14px] border px-3.5 py-2.5 text-field"
        :class="firstMoment.isUserComment ? 'comment-bubble-user w-[90%] max-w-120 self-end' : 'w-full max-w-140'"
        :aria-label="translate('comments.frontend.chat.about', { record: firstMoment.title })"
        data-comment-bubble
    >
        <header class="mb-2 flex min-w-0 items-center gap-1.5 text-small text-text-3">
            <Icon name="speech" :size="14" class="flex-none text-tone-warn" />
            <span class="flex-none">{{ translate("comments.frontend.chat.comment_on") }}</span>
            <Link
                :href="recordHref"
                preserve-scroll
                preserve-state
                class="flex min-w-0 items-center gap-1.25 rounded-control font-medium text-text decoration-text-4 underline-offset-3 hover:underline focus-visible:outline-2 focus-visible:outline-focus"
                :title="firstMoment.title"
                data-comment-record
            >
                <Icon :name="firstMoment.icon" :size="13" class="flex-none text-text-3" />
                <span class="truncate">{{ firstMoment.title }}</span>
            </Link>
        </header>
        <template v-for="{ id, at, href, mark, moment } in entries" :key="id">
            <CommentAnswer
                class="comment-part"
                :at="at"
                :href="href ?? moment.href"
                :mark="mark"
                :moment="moment"
                @open="openedKey = moment.comment.id"
            />
        </template>
    </article>
</template>

<style>
.comment-bubble {
    --wash: color-mix(in srgb, var(--tone-warn) 8%, var(--bg));
    --edge: color-mix(in srgb, var(--tone-warn) 34%, var(--bg));

    border-color: var(--edge);
    background: var(--wash);
}

.comment-bubble::after {
    position: absolute;
    bottom: -7px;
    left: 22px;
    width: 12px;
    height: 12px;
    border: solid var(--edge);
    border-width: 0 1px 1px 0;
    border-bottom-right-radius: 3px;
    background: var(--wash);
    content: "";
    transform: rotate(45deg);
}

.comment-bubble-user::after {
    right: 22px;
    left: auto;
}

.comment-part + .comment-part {
    margin: 10px -14px 0;
    padding: 10px 14px 0;
    border-top: 1px solid var(--edge);
}
</style>
