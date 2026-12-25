<script setup lang="ts">
import { router } from "@inertiajs/vue3";
import type { CommentTalkData } from "@generated/types/comments";
import RecordComments from "./RecordComments.vue";

/**
 * The talk a comment stands in, on the page of that comment: its words open the record they stand in, and a new comment
 * is written there.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    part: CommentTalkData;
    text: HTMLElement | null;
}>();

// ----------[ Methods ]----------

function openWords(): void {
    if (props.part.recordHref !== null) router.visit(props.part.recordHref);
}
</script>

<template>
    <RecordComments :part="part" :text="text" is-one-talk @show="openWords" />
</template>
