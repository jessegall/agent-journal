<script setup lang="ts">
import RecordComments from "@domain/comments/exports/RecordComments";
import type { CommentList } from "@domain/comments/exports/RecordComments";
import type { DocumentTextTabData } from "@generated/types/documents";
import DocumentComments from "../DocumentComments.vue";
import Notice from "./Notice.vue";

/**
 * A document's Text tab: whether it is shared publicly, its lines with their comments, and its comments.
 */
defineOptions({ inheritAttrs: false });
defineProps<{ text: DocumentTextTabData; comments: CommentList }>();
</script>

<template>
    <div class="flex flex-col gap-3">
        <template v-if="text.isPublic">
            <Notice>This document is shared publicly: a comment you leave here will be public.</Notice>
        </template>
        <DocumentComments v-bind="text.lines" />
        <RecordComments v-bind="text.comments" :comments="comments" />
    </div>
</template>
