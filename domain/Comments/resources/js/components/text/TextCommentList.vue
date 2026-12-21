<script setup lang="ts">
import { computed } from "vue";
import BaseButton from "@components/button/BaseButton.vue";
import GroupLabel from "@components/list/GroupLabel.vue";
import { dayTime } from "@shared/format";
import { translate } from "@shared/translate";
import { talksOf, type CommentTalk } from "../../commentTalks";
import { openedKey, placedKeys } from "../../openComment";
import CommentField from "../comment/CommentField.vue";
import type { TextCommentsData } from "@generated/types/comments";

/**
 * All comments on a text: those on its words in the order of the text, those on words that are gone and those on the
 * whole, each of which opens in its place, and the field for a comment on the whole.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    part: TextCommentsData;
    startsWriting?: boolean;
}>();

const emit = defineEmits<{
    done: [];
}>();

// ----------[ Computed ]----------

const talks = computed(() => talksOf(props.part.comments.comments));

const groups = computed(() =>
    [
        {
            label: translate("comments.frontend.text.list_text"),
            talks: placedKeys.value.flatMap((key) => talks.value.filter((talk) => talk.key === key)),
        },
        {
            label: translate("comments.frontend.text.list_gone"),
            talks: talks.value.filter((talk) => talk.start.quote !== null && !placedKeys.value.includes(talk.key)),
        },
        {
            label: translate("comments.frontend.text.list_whole"),
            talks: talks.value.filter((talk) => talk.start.quote === null),
        },
    ].filter((group) => group.talks.length > 0),
);

// ----------[ Methods ]----------

function aboutOf({ start, answers }: CommentTalk): string {
    const parts = [start.authorName, dayTime(start.time, new Date())];

    if (answers.length > 0) {
        parts.push(translate("comments.frontend.text.answer_count", { count: answers.length }));
    }

    return parts.join(" · ");
}

function open(talk: CommentTalk): void {
    openedKey.value = talk.key;
    emit("done");
}
</script>

<template>
    <div class="flex flex-col gap-0.5 p-1" data-text-comment-list>
        <template v-for="group in groups" :key="group.label">
            <GroupLabel place="menu">{{ group.label }}</GroupLabel>
            <template v-for="talk in group.talks" :key="talk.key">
                <BaseButton
                    class="block w-full rounded-control p-2 text-left text-field hover:bg-hover focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-focus"
                    :data-listed-comment="talk.key"
                    @click="open(talk)"
                >
                    <template v-if="talk.start.quote">
                        <span class="mb-0.5 line-clamp-2 border-l-2 border-border-3 pl-2 text-small text-text-3">
                            {{ talk.start.quote }}
                        </span>
                    </template>
                    <span class="line-clamp-2 text-text">{{ talk.start.text }}</span>
                    <span class="mt-px block text-small text-text-3">{{ aboutOf(talk) }}</span>
                </BaseButton>
            </template>
        </template>
        <CommentField
            class="p-1 pt-2"
            :href="part.comments.sendHref"
            :placeholder="translate('comments.frontend.text.write_whole')"
            :submit="translate('comments.frontend.panel.comment')"
            :starts-writing="startsWriting"
        />
    </div>
</template>
