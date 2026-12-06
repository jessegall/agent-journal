<script setup lang="ts">
import Stack from "@components/layout/Stack.vue";
import { InfiniteScroll, Link } from "@inertiajs/vue3";
import { nextTick, ref, useTemplateRef, watch } from "vue";
import Button from "@components/button/Button.vue";
import StateBadge from "@components/feedback/StateBadge.vue";
import type { ReloadOptions } from "@inertiajs/core";
import type { PhaseTaskPageData } from "@generated/types/plans";
import HintText from "@components/Text/HintText.vue";

/**
 * A phase's tasks in order, a page at a time, each link opening its task on the task's own page; a waiting task also
 * offers View prerequisites. Load more appends the next page and focuses its first row, and a failed page offers Retry.
 */
const props = defineProps<{
    page: PhaseTaskPageData;
    phaseName: string;
    path: string;
    parameters: ReloadOptions;
}>();
const emit = defineEmits<{ ended: [] }>();
const items = useTemplateRef<HTMLElement[]>("items");
const firstNewItem = ref<number>();

function requestMore(fetch: () => void): void {
    firstNewItem.value = props.page.records.length;
    fetch();
}

watch(() => props.page, async () => {
    const index = firstNewItem.value;

    if (index === undefined) return;
    firstNewItem.value = undefined;
    await nextTick();
    const first = items.value?.[index]?.querySelector<HTMLElement>("a");

    if (first === undefined || first === null) {
        emit("ended");

        return;
    }

    first.focus();
});
</script>

<template>
    <Stack gap="tight">
        <template v-if="page.records.length === 0">
            <HintText>This phase has no tasks yet.</HintText>
        </template>
        <InfiniteScroll
            :data="path"
            :params="parameters"
            as="ol"
            class="flex flex-col gap-1"
            :aria-label="`Tasks of ${phaseName}`"
            manual
            only-next
            preserve-url
        >
            <template v-for="task in page.records" :key="task.number">
                <li ref="items" class="flex flex-wrap items-center gap-2 px-1 py-0.5">
                    <Link
                        :href="task.url"
                        class="min-w-0 rounded-control text-text underline-offset-2 hover:underline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-text [overflow-wrap:anywhere]"
                        ><span class="font-mono text-small tabular-nums text-text-3">Task {{ task.number }}</span> ·
                        {{ task.title }}</Link
                    >
                    <StateBadge :label="task.stateLabel" outlined />
                    <template v-if="task.hasWaits">
                        <Link
                            :href="task.url"
                            class="text-small text-text-2 underline-offset-2 hover:underline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-text"
                            >View prerequisites for task {{ task.number }}</Link
                        >
                    </template>
                </li>
            </template>
            <template #next="{ fetch, hasMore, loading }">
                <li v-if="hasMore">
                    <Button size="small" variant="bordered" :pending="loading" @click="requestMore(fetch)">
                        Load more
                    </Button>
                </li>
            </template>
        </InfiniteScroll>
    </Stack>
</template>
