<script setup lang="ts">
import RichText from "@library/RichText";
import type { RecordCommentView, TextCommentView } from "@generated/types/comments";
import SwitchItem from "@library/SwitchItem";
import TextLink from "@library/TextLink";
import { useAppContext } from "@library/appContext";
import { dateTime } from "@library/format";
import { computed } from "vue";

/**
 * One comment in a list: who left it and when, what it is about, and its text. A whole-record comment offers to open
 * its record; a text comment names its version and lines, says when that version is older, and opens its place.
 */
const props = defineProps<{
    item: RecordCommentView | TextCommentView;
    currentVersion?: string;
}>();

defineEmits<{ open: [commentId: string] }>();

const comment = props.item.comment;
const { viewer } = useAppContext();
// The viewer's own comment reads You; anyone else's, its author's name.
const author = computed(() =>
    comment.authorType === "user" && comment.authorId === viewer.value.id ? "You" : comment.authorLabel,
);
</script>

<template>
    <article class="flex flex-col gap-1">
        <p class="text-small text-text-3">
            {{ author }} · <time :datetime="comment.createdAt">{{ dateTime(comment.createdAt) }}</time>
        </p>
        <SwitchItem :item="item" by="type">
            <template #record>
                <TextLink class="self-start text-small" @click="$emit('open', comment.id)">
                    On the whole record: open record
                </TextLink>
            </template>
            <template #text="{ item: text }">
                <TextLink class="self-start text-small" @click="$emit('open', comment.id)">
                    On {{ text.anchor.versionLabel }}, lines {{ text.anchor.firstLine }}–{{ text.anchor.lastLine }}
                    <template v-if="currentVersion !== undefined && text.anchor.versionId !== currentVersion">
                        (on an older version): open where it was</template
                    >
                </TextLink>
            </template>
        </SwitchItem>
        <RichText :html="comment.bodyHtml" />
    </article>
</template>
