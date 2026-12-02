<script setup lang="ts">
import Button from "@library/Button";
import Dot from "@library/Dot";
import { load, webSubagentBranch } from "@library/loaders";
import type { SubagentBranchData } from "@library/CoreTypes";
import { ref, watch } from "vue";
import { stateOf } from "../../../components/agentsAtWork/agentsAtWork";

/**
 * The chat bar's way to the agents the chosen agent delegated work to, with the badge of their standing; hidden while
 * it delegated nothing.
 */
const props = defineProps<{ agentId: string }>();
const emit = defineEmits<{ open: [] }>();

const branch = ref<SubagentBranchData | null>(null);

watch(() => props.agentId, (agentId) => {
    branch.value = null;
    load(webSubagentBranch, { rootId: agentId, parentId: agentId, cursor: null }).then((answer) => {
        if (answer.status === "ok") branch.value = answer.value;
    });
}, { immediate: true });
</script>

<template>
    <template v-if="branch && branch.children.length > 0">
        <Button variant="ghost" size="sm" data-agents-at-work-button @click="emit('open')">
            <template v-if="branch.badge"><Dot :state="stateOf(branch.badge)" /></template>
            Agents at work · {{ branch.children.length }}
        </Button>
    </template>
</template>
