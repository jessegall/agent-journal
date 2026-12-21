<script setup lang="ts">
import { ref, useTemplateRef } from "vue";
import { Link } from "@inertiajs/vue3";
import ActorAvatar from "@components/icon/ActorAvatar.vue";
import DriverMark from "@components/icon/DriverMark.vue";
import Icon from "@components/icon/Icon.vue";
import { clockTime } from "@shared/format";
import { translate } from "@shared/translate";
import { useFoldedText } from "@shared/useFoldedText";
import type { ChatEntryData } from "@generated/types/chat";
import type { CommentMomentData } from "@generated/types/comments";

/**
 * One comment in the chat with its answer: the words it is about, the comment on one line, and the answer folded to its
 * first lines.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    entry: ChatEntryData;
    moment: CommentMomentData;
}>();

defineEmits<{
    open: [];
}>();

const FOLDED = "line-clamp-3";

// ----------[ State ]----------

const isOpen = ref(false);
const answer = useTemplateRef<HTMLElement>("answer");

// ----------[ Composables ]----------

const { isLong } = useFoldedText(answer, () => props.moment.answer, FOLDED);
</script>

<template>
    <div class="grid min-w-0 gap-1.75" data-comment-answer>
        <template v-if="moment.quote">
            <p class="min-w-0 truncate leading-5 text-text-2" :title="moment.quote">
                <mark class="comment-quote px-0.5 py-px text-inherit">{{ moment.quote }}</mark>
            </p>
        </template>
        <p class="flex min-w-0 items-center gap-1.75 text-text-2">
            <ActorAvatar :name="moment.writerName" />
            <span class="flex-none font-medium text-text">{{ moment.writerName }}</span>
            <span class="min-w-0 truncate" :title="moment.question">{{ moment.question }}</span>
        </p>
        <div>
            <p class="flex items-center gap-1.75">
                <template v-if="entry.author.mark">
                    <span class="grid size-4.5 flex-none place-items-center" aria-hidden="true">
                        <DriverMark :mark="entry.author.mark" :size="16" />
                    </span>
                </template>
                <template v-else><ActorAvatar :name="entry.author.name" /></template>
                <span class="min-w-0 truncate font-medium">{{ entry.author.name }}</span>
                <time class="ml-auto flex-none pl-2 text-small text-text-3 tabular-nums" :datetime="entry.at">
                    {{ clockTime(entry.at) }}
                </time>
                <Link
                    :href="entry.href ?? moment.href"
                    preserve-scroll
                    preserve-state
                    class="-my-0.75 -mr-1.5 ml-0.5 flex h-6 flex-none items-center gap-0.75 rounded-control pr-1 pl-1.75 text-small text-text-2 hover:bg-hover hover:text-text focus-visible:outline-2 focus-visible:outline-focus pointer-coarse:h-9"
                    data-comment-open
                    @click="$emit('open')"
                >
                    {{ translate("comments.frontend.chat.open") }}
                    <Icon name="chevron" :size="12" />
                </Link>
            </p>
            <p
                ref="answer"
                class="mt-0.5 leading-[1.55] whitespace-pre-line [overflow-wrap:anywhere]"
                :class="{ [FOLDED]: !isOpen }"
                data-comment-text
            >
                {{ moment.answer }}
            </p>
        </div>
        <button
            v-if="isLong"
            type="button"
            class="-mb-0.75 -ml-0.75 flex h-6 items-center gap-1.25 justify-self-start rounded-control pr-1.5 pl-0.75 text-small text-text-3 hover:text-text focus-visible:outline-2 focus-visible:outline-focus pointer-coarse:h-9"
            :aria-expanded="isOpen"
            data-comment-more
            @click="isOpen = !isOpen"
        >
            <Icon name="chevron-down" :size="12" :class="{ 'rotate-180': isOpen }" />
            {{ translate(isOpen ? "comments.frontend.chat.less" : "comments.frontend.chat.more") }}
        </button>
    </div>
</template>

<style>
.comment-quote {
    background: color-mix(in srgb, var(--tone-warn) 20%, transparent);
    box-shadow: 0 1.5px 0 color-mix(in srgb, var(--tone-warn) 65%, transparent);
}
</style>
