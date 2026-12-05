<script setup lang="ts">
import IconButton from "@components/button/IconButton.vue";
import Button from "@components/button/Button.vue";
import type { ProblemAction, ProblemConsoleData, ProblemListItemData } from "@generated/types/problems";
import ProblemItem from "./ProblemItem.vue";
import type { ProblemHistory } from "./problemTypes";

/**
 * One opened group of the console's history: its problems, and the pages before and after them; Fixed offers the
 * earlier fixes, Ignored shows them all again.
 */
const props = defineProps<{ history: ProblemConsoleData; view: ProblemHistory; busy: boolean }>();

const emit = defineEmits<{ act: [action: ProblemAction, problem?: ProblemListItemData]; read: [view: ProblemHistory] }>();

function readAt(cursor: string): void {
    emit("read", { ...props.view, cursor });
}
</script>

<template>
    <template v-if="view.section === 'fixed'">
        <p class="m-0 text-meta text-text-3">{{ view.older ? "Earlier" : "Today" }}</p>
    </template>
    <template v-for="problem in history.items" :key="problem.id">
        <div :data-problem-id="problem.id">
            <ProblemItem
                :problem="problem"
                :section="history.section"
                :busy="busy"
                @act="emit('act', $event, problem)"
            />
        </div>
    </template>
    <div class="flex gap-2 pb-3">
        <template v-if="history.previous">
            <IconButton icon="back" size="sm" label="The page before" @click="readAt(history.previous)" />
        </template>
        <template v-if="history.next">
            <Button size="sm" @click="readAt(history.next)">More</Button>
        </template>
        <template v-if="view.section === 'fixed' && !view.older">
            <Button size="sm" @click="emit('read', { section: 'fixed', older: true })">Earlier fixes</Button>
        </template>
        <template v-if="view.section === 'ignored'">
            <Button size="sm" :disabled="busy" @click="emit('act', 'show-all')">Show them again</Button>
        </template>
    </div>
</template>
