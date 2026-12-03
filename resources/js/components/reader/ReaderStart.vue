<script setup lang="ts">
import EmptyState from "@components/feedback/EmptyState.vue";
import type { IconName } from "@components/icon/Icon.vue";

/**
 * What a list page's reader holds while nothing is chosen (Home v6 step 43): the page's mark, its name, one line on
 * what it is for, and its quick actions, centred both ways. Choosing a row, or a quick action, opens it.
 */
defineProps<{ icon: IconName; title: string; text: string }>();
</script>

<template>
    <EmptyState :title="title" :text="text" :icon="icon" fill data-reader-start>
        <template v-if="$slots.default">
            <div class="flex flex-wrap justify-center gap-2"><slot /></div>
        </template>
    </EmptyState>
</template>
