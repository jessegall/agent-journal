<script setup lang="ts">
import Button from "@library/Button";
import Dot from "@library/Dot";
import { load, webSubagentBranch } from "@library/loaders";
import type { SubagentBranchData, SubagentSummaryData } from "@library/CoreTypes";
import { ref } from "vue";
import { STATUS_WORDS, stateOf } from "./agentsAtWork";

/**
 * One child in the Agents at work tree: its status dot and word, its name, and a fold that reads its own children
 * the first time it opens. Choosing the row picks its job.
 */
const props = defineProps<{ child: SubagentSummaryData; rootId: string; depth: number; selectedJobId: string | null }>();
const emit = defineEmits<{ select: [jobId: string] }>();

const isOpen = ref(false);
const branch = ref<SubagentBranchData | null>(null);

function toggle(): void {
    isOpen.value = !isOpen.value;

    if (isOpen.value && branch.value === null) {
        load(webSubagentBranch, { rootId: props.rootId, parentId: props.child.childId, cursor: null }).then((answer) => {
            if (answer.status === "ok") branch.value = answer.value;
        });
    }
}
</script>

<template>
    <li>
        <div
            :class="[
                'flex items-center gap-2 py-1.5 pr-3',
                child.jobId === selectedJobId ? 'bg-sel' : 'hover:bg-hover',
            ]"
            :style="{ paddingLeft: `${12 + depth * 16}px` }"
            :data-agent-row="child.jobId"
        >
            <template v-if="child.descendantCount > 0">
                <Button
                    variant="bare"
                    class="w-4 text-text-3"
                    :aria-expanded="isOpen"
                    :aria-label="`Children of ${child.childName}`"
                    @click="toggle"
                >
                    {{ isOpen ? "▾" : "▸" }}
                </Button>
            </template>
            <template v-else><span class="w-4" /></template>
            <Button variant="bare" class="flex min-w-0 flex-1 items-center gap-2 text-left" @click="emit('select', child.jobId)">
                <Dot :state="stateOf(child.status)" />
                <span class="truncate">{{ child.childName }}</span>
                <span class="ml-auto flex-none text-badge text-text-3">{{ STATUS_WORDS[child.status] }}</span>
            </Button>
        </div>
        <template v-if="isOpen && branch">
            <ul role="group">
                <template v-for="grandchild in branch.children" :key="grandchild.jobId">
                    <AgentTreeRow
                        :child="grandchild"
                        :root-id="rootId"
                        :depth="depth + 1"
                        :selected-job-id="selectedJobId"
                        @select="(jobId) => emit('select', jobId)"
                    />
                </template>
            </ul>
        </template>
    </li>
</template>
