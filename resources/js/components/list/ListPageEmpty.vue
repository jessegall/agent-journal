<script setup lang="ts">
import CallToAction from "@components/button/CallToAction.vue";
import EmptyState from "@components/feedback/EmptyState.vue";
import type { ListFrameData, PageActionData } from "@/generated/types/core";

/**
 * What a list page shows when it has nothing to list, with the page's first action.
 */

// ----------[ Setup ]----------

defineProps<{
    notice: ListFrameData["empty"];
    action?: PageActionData;
}>();
</script>

<template>
    <EmptyState v-bind="notice" data-list-page-empty>
        <template v-if="action">
            <CallToAction :action="action" />
        </template>
    </EmptyState>
</template>
