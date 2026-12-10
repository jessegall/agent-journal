<script setup lang="ts">
import { usePage } from "@inertiajs/vue3";
import ListSkeleton from "@components/list/ListSkeleton.vue";
import Button from "@components/button/Button.vue";
import EmptyState from "@components/feedback/EmptyState.vue";
import SidePanelHeader from "@components/reader/SidePanelHeader.vue";
import { useOccurrence } from "@shared/usePanelVisit";
import type { SubagentData, SubagentsData } from "@generated/types/chat";
import { computed, ref, watch } from "vue";
import AgentDetail from "../components/agentsAtWork/AgentDetail.vue";
import AgentTreeItem from "../components/agentsAtWork/AgentTreeItem.vue";

/**
 * The subagents the chat's agent dispatched, as a tree beside the chat: each child with its status, folded branches for
 * its own children; a chosen child opens in its place with Back. The tree is read again while the panel is open.
 */
const props = defineProps<{ recordKey: string }>();
const emit = defineEmits<{ close: [] }>();

const selectedChild = ref<SubagentData | null>(null);
const { value: occurrence, state, open: read } = useOccurrence<SubagentsData>(
    "agentBranch",
    "agentBranches",
    () => props.recordKey,
);
const branch = computed(() => occurrence.value ?? null);
const isUnreadable = computed(() => state.value === "unavailable" || state.value === "failed");

watch(
    () => props.recordKey,
    () => {
        selectedChild.value = null;
        read();
    },
    { immediate: true },
);
const page = usePage();
watch(() => page.props.conversation, read);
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
                    <EmptyState role="alert" density="panel" title="Couldn’t load subagents" text="Please try again.">
                        <Button size="small" @click="read">Try again</Button>
                    </EmptyState>
                </template>
                <template v-else-if="branch === null">
                    <ListSkeleton :count="5" lead trail label="Loading subagents" class="py-1" />
                </template>
                <template v-else-if="branch.children.length === 0">
                    <EmptyState density="panel" title="No subagents" text="This agent hasn’t started any subagents yet." />
                </template>
                <template v-else>
                    <ul role="tree" aria-label="Subagents" class="py-1 text-body">
                        <template v-for="child in branch.children" :key="child.id">
                            <AgentTreeItem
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
