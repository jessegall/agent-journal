<script setup lang="ts">
import RichText from "@components/Text/RichText.vue";
import type { TaskBriefExcerpt } from "@generated/types/tasks";

/**
 * A task's Brief tab: the brief drawn from its Markdown, or the part of it a search found, or that the part is gone.
 */
defineOptions({ inheritAttrs: false });
defineProps<{ brief?: string; excerpt?: TaskBriefExcerpt }>();
</script>

<template>
    <template v-if="excerpt?.isGone">
        <p class="text-body text-text-3" data-task-excerpt-gone>That part of the brief is no longer there; search again.</p>
    </template>
    <template v-else-if="excerpt">
        <p class="text-body whitespace-pre-wrap text-text-2 [overflow-wrap:anywhere]" data-task-brief>{{ excerpt.text }}</p>
    </template>
    <template v-else-if="brief !== undefined">
        <RichText class="text-body [overflow-wrap:anywhere]" :html="brief" data-task-brief />
    </template>
</template>
