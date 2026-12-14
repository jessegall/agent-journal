<script setup lang="ts">
import PrimaryButton from "@components/button/PrimaryButton.vue";
import EmptyState from "@components/feedback/EmptyState.vue";
import type { PageActionData, PageNoticeData } from "@/generated/types/core";

/**
 * Why a file shows nothing, with its download while it is still stored.
 */

// ----------[ Setup ]----------

defineProps<{
    notice: PageNoticeData;
    download?: PageActionData;
}>();
</script>

<template>
    <EmptyState density="panel" class="h-full" :title="notice.title" :text="notice.text" data-file-preview-notice>
        <template v-if="download">
            <PrimaryButton size="small" :href="download.href ?? undefined" download>
                {{ download.label }}
            </PrimaryButton>
        </template>
    </EmptyState>
</template>
