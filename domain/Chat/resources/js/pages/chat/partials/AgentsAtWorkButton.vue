<script setup lang="ts">
import { usePage } from "@inertiajs/vue3";
import Button from "@components/button/Button.vue";
import Dot from "@components/feedback/Dot.vue";
import { load, chatSubagents } from "@shared/loaders";
import type { SubagentData, SubagentsData } from "@generated/types/chat";
import { computed, ref, watch } from "vue";
import { agentStates } from "../../../sessionStyles";

/**
 * The chat bar's way to the subagents the chosen agent dispatched, with a working dot while one of them works; hidden
 * while it dispatched none, and read again while shown so a new child appears.
 */
const props = defineProps<{ agentId: string }>();
const emit = defineEmits<{ open: [] }>();

const branch = ref<SubagentsData | null>(null);
const isOneWorking = computed(() => branch.value?.children.some(isWorking) === true);

function isWorking(child: SubagentData): boolean {
    return agentStates[child.status.sessionStatus] === "working";
}

function read(): void {
    load(chatSubagents, { agentId: props.agentId }).then((answer) => {
        if (answer.status === "ok") branch.value = answer.value;
    });
}

watch(
    () => props.agentId,
    () => {
        branch.value = null;
        read();
    },
    { immediate: true },
);
const page = usePage();
watch(() => page.props.chat, read);
</script>

<template>
    <template v-if="branch && branch.children.length > 0">
        <Button variant="ghost" size="sm" data-agents-at-work-button @click="emit('open')">
            <template v-if="isOneWorking"><Dot state="working" /></template>
            Subagents · {{ branch.children.length }}
        </Button>
    </template>
</template>
