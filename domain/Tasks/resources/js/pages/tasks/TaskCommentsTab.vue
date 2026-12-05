<script setup lang="ts">
import RecordComments from "@domain/comments/exports/RecordComments";
import type { CommentList } from "@domain/comments/exports/RecordComments";
import type { TaskPageTargetData } from "@generated/types/tasks";

/**
 * A task's Comments tab: a page of its comments and the way to add one.
 */
defineOptions({ inheritAttrs: false });
defineProps<{ target: TaskPageTargetData; comments: CommentList }>();
</script>

<template>
    <RecordComments :comments="comments" :target="target.label" />
</template>
