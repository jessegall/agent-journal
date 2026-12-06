<script setup lang="ts">
import type { CommentList, RecordCommentsSectionData } from "@generated/types/comments";
import CommentsPanel from "./partials/CommentsPanel.vue";

/**
 * A record's comments as a native part any record page mounts: the page's comments, grown through Inertia's infinite
 * scroll, the composer, and its text choices when the part names the version.
 */
defineProps<RecordCommentsSectionData & { comments: CommentList }>();
</script>

<template>
    <CommentsPanel :comments="comments" :target="target" :version="version" :reads="reads" />
</template>
