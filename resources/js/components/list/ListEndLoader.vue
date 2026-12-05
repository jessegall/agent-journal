<script setup lang="ts">
import { onBeforeUnmount, onMounted, useTemplateRef } from "vue";
import Button from "@components/button/Button.vue";
import InlineLoading from "@components/feedback/InlineLoading.vue";
import SkeletonLines from "@components/feedback/SkeletonLines.vue";

/**
 * The last row of a list that has more: it asks for the next page once it scrolls into view, and offers Load more for
 * a reader that does not scroll. While a page is read it shows that it is loading.
 */
const props = defineProps<{ isLoading: boolean; automatic?: boolean; loadingLabel?: string }>();
const emit = defineEmits<{ load: [] }>();

const canObserve = typeof IntersectionObserver !== "undefined";
const item = useTemplateRef<HTMLElement>("row");
let watcher: IntersectionObserver | null = null;

onMounted(() => {
    if (!canObserve || item.value === null) return;

    watcher = new IntersectionObserver(requestWhenSeen);
    watcher.observe(item.value);
});

onBeforeUnmount(() => watcher?.disconnect());

function requestWhenSeen(entries: IntersectionObserverEntry[]): void {
    if (entries.some((entry) => entry.isIntersecting) && !props.isLoading) emit("load");
}
</script>

<template>
    <div ref="row" class="flex justify-center p-2" data-list-end-loader>
        <template v-if="isLoading && automatic">
            <div class="w-full">
                <SkeletonLines :count="2" :label="loadingLabel" />
            </div>
        </template>
        <template v-else-if="isLoading">
            <InlineLoading>Loading more…</InlineLoading>
        </template>
        <template v-else-if="!automatic || !canObserve">
            <Button size="small" variant="bare" data-list-end-load @click="emit('load')">Load more</Button>
        </template>
    </div>
</template>
