<script setup lang="ts" generic="Item">
import EmptyState from "@components/feedback/EmptyState.vue";
import Spinner from "@components/feedback/Spinner.vue";
import type { PageNoticeData } from "@/generated/types/core";

/**
 * The items of a panel once they are there: a spinner until then, and the notice when there are none.
 */

// ----------[ Setup ]----------

defineProps<{
    items: Item[] | undefined;
    empty: PageNoticeData;
}>();

defineSlots<{
    default: (props: { items: Item[] }) => unknown;
}>();
</script>

<template>
    <template v-if="!items">
        <div class="flex justify-center p-4"><Spinner /></div>
    </template>
    <template v-else-if="items.length === 0">
        <EmptyState density="panel" fill :icon="empty.icon" :title="empty.title" :text="empty.text" />
    </template>
    <template v-else>
        <slot :items="items" />
    </template>
</template>
