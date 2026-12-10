<script setup lang="ts">
import { computed } from "vue";
import RecordComments from "@domain/comments/exports/RecordComments";
import type { CommentList } from "@domain/comments/exports/RecordComments";
import type {
    DocumentBodyData,
    DocumentCommentContextData,
    DocumentFeedbackSectionData,
} from "@generated/types/documents";
import DocumentComments from "../DocumentComments.vue";
import { annotationsOf } from "../annotations";
import Notice from "./Notice.vue";

/**
 * A document's Text tab: whether it is shared publicly, its text with the comments anchored to the revision on screen,
 * and its comments. The anchored comments come from the comments page and the lookup of an anchor beyond it.
 */
defineOptions({ inheritAttrs: false });
const props = defineProps<{
    documentText: DocumentBodyData;
    commentContext: DocumentCommentContextData;
    comments: CommentList;
    anchoredComments?: CommentList;
    publicShare: boolean;
    feedbackChoices?: DocumentFeedbackSectionData;
}>();
const annotations = computed(() => annotationsOf(props.documentText.revision, props.comments, props.anchoredComments));
</script>

<template>
    <div class="flex flex-col gap-3">
        <template v-if="publicShare">
            <Notice>This document is shared publicly: a comment you leave here will be public.</Notice>
        </template>
        <DocumentComments
            :document-text="documentText"
            :comment-context="commentContext"
            :annotations="annotations"
            :feedback-choices="feedbackChoices"
        />
        <RecordComments v-bind="commentContext.comments" :comments="comments" />
    </div>
</template>
