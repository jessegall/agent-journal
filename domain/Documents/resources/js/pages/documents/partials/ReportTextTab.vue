<script setup lang="ts">
import RichText from "@components/Text/RichText.vue";
import RecordComments from "@domain/comments/exports/RecordComments";
import type { CommentList } from "@domain/comments/exports/RecordComments";
import type { ReportTextPage } from "@generated/types/documents";
import Notice from "./Notice.vue";

/**
 * A report's Text tab: its text, whether it is shared publicly, and its comments.
 */
defineOptions({ inheritAttrs: false });
defineProps<{
    text: NonNullable<ReportTextPage["text"]>;
    commentContext: NonNullable<ReportTextPage["commentContext"]>;
    publicShare: NonNullable<ReportTextPage["publicShare"]>;
    comments: CommentList;
}>();
</script>

<template>
    <div class="flex flex-col gap-3">
        <RichText :html="text" />
        <template v-if="publicShare">
            <Notice>This report is shared publicly: a comment you leave here will be public.</Notice>
        </template>
        <RecordComments v-bind="commentContext" :comments="comments" />
    </div>
</template>
