<script setup lang="ts">
import Stack from "@components/layout/Stack.vue";
import RetryNotice from "@components/feedback/RetryNotice.vue";
import { Link } from "@inertiajs/vue3";
import { nextTick, ref, useTemplateRef, watch } from "vue";
import Button from "@components/button/Button.vue";
import StateBadge from "@components/feedback/StateBadge.vue";
import type { PhasePages } from "../../../usePhasePages";
import HintText from "@components/Text/HintText.vue";

/**
 * A phase's tasks in order, a page at a time, each link opening its task on the task's own page; a waiting task also
 * offers View prerequisites. Load more appends the next page and focuses its first row, and a failed page offers Retry.
 */
const props = defineProps<{ pages: PhasePages; phaseName: string }>();
const emit = defineEmits<{ loadMore: []; retry: []; ended: [] }>();

const items = useTemplateRef<HTMLElement[]>("items");
const isWaitingForMore = ref(false);
function askMore(): void {
    isWaitingForMore.value = true;
    emit("loadMore");
}

watch(
    () => [props.pages.status, props.pages.rows.length] as const,
    async ([status]) => {
        if (!isWaitingForMore.value || status !== "shown") {
            return;
        }

        isWaitingForMore.value = false;
        await nextTick();
        const first = items.value?.[props.pages.firstNewRow]?.querySelector<HTMLElement>("a") ?? null;

        if (first === null) {
            emit("ended");

            return;
        }

        first.focus();
    },
);
</script>

<template>
    <Stack gap="tight">
        <template v-if="pages.rows.length === 0 && pages.status === 'shown'">
            <HintText>This phase has no tasks yet.</HintText>
        </template>
        <ol class="flex flex-col gap-1" :aria-label="`Tasks of ${phaseName}`">
            <template v-for="task in pages.rows" :key="task.number">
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
                            :href="`${task.url}?section=waits`"
                            class="text-small text-text-2 underline-offset-2 hover:underline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-text"
                            >View prerequisites for task {{ task.number }}</Link
                        >
                    </template>
                </li>
            </template>
        </ol>
        <template v-if="pages.status === 'failed'">
            <RetryNotice>
                These tasks could not be read.
                <template #action>
                    <Button size="small" variant="bordered" @click="emit('retry')">Retry</Button>
                </template>
            </RetryNotice>
        </template>
        <template v-else-if="pages.nextAfter !== undefined">
            <div>
                <Button size="small" variant="bordered" :pending="pages.status === 'loading'" @click="askMore"
                    >Load more</Button
                >
            </div>
        </template>
    </Stack>
</template>
