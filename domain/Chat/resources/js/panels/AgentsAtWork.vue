<script setup lang="ts">
import Button from "@library/Button";
import EmptyState from "@library/EmptyState";
import SidePanelHeader from "@library/SidePanelHeader";
import { load, LoaderCancelled, chatSubagents } from "@library/loaders";
import type { SubagentData, SubagentsData } from "@generated/types/chat";
import { onBeforeUnmount, ref, watch } from "vue";
import AgentDetail from "../components/agentsAtWork/AgentDetail.vue";
import AgentTreeRow from "../components/agentsAtWork/AgentTreeRow.vue";

/**
 * The subagents the chat's agent dispatched, as a tree beside the chat: each child with its status, folded branches for
 * its own children; a chosen child opens in its place with Back. The tree is read again while the panel is open.
 */
const props = defineProps<{ recordKey: string }>();
const emit = defineEmits<{ close: [] }>();

// A loader answer is no page prop, so usePoll cannot reread it; the chat's live prop does not carry the tree.
const REREAD_MILLISECONDS = 5_000;

const branch = ref<SubagentsData | null>(null);
const isUnreadable = ref(false);
const selectedChild = ref<SubagentData | null>(null);

function read(): void {
    load(chatSubagents, { agentId: props.recordKey }).then(
        (answer) => {
            if (answer.status === "ok") {
                branch.value = answer.value;
                isUnreadable.value = false;
            } else {
                isUnreadable.value = true;
            }
        },
        (error: Error) => {
            if (!(error instanceof LoaderCancelled)) isUnreadable.value = true;
        },
    );
}

function readAgain(): void {
    if (!document.hidden) read();
}

watch(
    () => props.recordKey,
    () => {
        branch.value = null;
        selectedChild.value = null;
        read();
    },
    { immediate: true },
);
const timer = window.setInterval(readAgain, REREAD_MILLISECONDS);
onBeforeUnmount(() => window.clearInterval(timer));
</script>

<template>
    <div class="flex min-h-0 flex-1 flex-col" :data-agents-at-work="recordKey">
        <SidePanelHeader icon="agents" title="Subagents" @close="emit('close')" />
        <!-- A chosen subagent keeps its own header and tabs in place, so only the list scrolls here. -->
        <template v-if="selectedChild">
            <AgentDetail :child="selectedChild" @back="selectedChild = null" />
        </template>
        <template v-else>
            <div class="min-h-0 flex-1 overflow-y-auto">
                <template v-if="isUnreadable">
                    <div role="alert" class="p-6">
                        <EmptyState title="The subagents could not be read" text="The journal did not answer." />
                        <div class="mt-2 flex justify-center">
                            <Button size="small" @click="read">Try again</Button>
                        </div>
                    </div>
                </template>
                <template v-else-if="branch === null">
                    <div class="space-y-2 p-4" aria-busy="true">
                        <template v-for="line in 5" :key="line">
                            <div class="h-5 animate-pulse rounded bg-hover motion-reduce:animate-none" />
                        </template>
                    </div>
                </template>
                <template v-else-if="branch.children.length === 0">
                    <div class="p-6">
                        <EmptyState title="No subagents" text="This agent has dispatched no subagent yet." />
                    </div>
                </template>
                <template v-else>
                    <ul role="tree" aria-label="Subagents" class="py-1 text-body">
                        <template v-for="child in branch.children" :key="child.id">
                            <AgentTreeRow
                                :child="child"
                                :depth="0"
                                :selected-child-id="null"
                                @select="(chosen) => (selectedChild = chosen)"
                            />
                        </template>
                    </ul>
                </template>
            </div>
        </template>
    </div>
</template>
