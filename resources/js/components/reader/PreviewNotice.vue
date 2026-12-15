<script setup lang="ts">
import EmptyState from "@components/feedback/EmptyState.vue";
import type { PageNoticeData } from "@/generated/types/core";

/**
 * Why a file shows nothing; the reader's own Download stays beside it.
 */

// ----------[ Setup ]----------

defineProps<{
    notice: PageNoticeData;
}>();
</script>

<template>
    <EmptyState density="panel" class="h-full" :title="notice.title" :text="notice.text" data-file-preview-notice />
</template>
