<script setup lang="ts">
import CallToAction from "@components/button/CallToAction.vue";
import EmptyState from "@components/feedback/EmptyState.vue";
import type { IconName } from "@components/icon/Icon.vue";
import type { PageActionData } from "@/generated/types/core";

/**
 * What the place beside a list holds while nothing is chosen: the page's mark, its name, what it is for and its first
 * action, centred both ways.
 */

// ----------[ Setup ]----------

defineProps<{
    icon: IconName;
    title: string;
    text: string;
    action?: PageActionData;
}>();
</script>

<template>
    <EmptyState :title="title" :text="text" :icon="icon" fill data-reader-start>
        <template v-if="action">
            <CallToAction :action="action" />
        </template>
    </EmptyState>
</template>
