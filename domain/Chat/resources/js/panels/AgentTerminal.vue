<script setup lang="ts">
import { usePage } from "@inertiajs/vue3";
import Button from "@components/button/Button.vue";
import SkeletonLines from "@components/feedback/SkeletonLines.vue";
import EmptyState from "@components/feedback/EmptyState.vue";
import SidePanelHeader from "@components/reader/SidePanelHeader.vue";
import TerminalScreen from "@components/display/TerminalScreen.vue";
import { load, LoaderCancelled, chatAgentTerminal } from "@shared/loaders";
import type { AgentTerminalData } from "@generated/types/chat";
import { computed, ref, watch } from "vue";
import TerminalCommandLine from "../components/terminal/TerminalCommandLine.vue";

/**
 * An agent's terminal beside the chat, in the library's terminal: each command it ran on one line, oldest first,
 * opening to what it printed; it reads again as the chat changes.
 */
const props = defineProps<{ recordKey: string }>();
const emit = defineEmits<{ close: [] }>();

const terminal = ref<AgentTerminalData | null>(null);
const isUnreadable = ref(false);
const subline = computed(() => (terminal.value === null ? undefined : `Commands ${terminal.value.agentName} ran`));

function read(): void {
    load(chatAgentTerminal, { agentId: props.recordKey }).then(
        (answer) => {
            isUnreadable.value = answer.status !== "ok";
            if (answer.status === "ok") terminal.value = answer.value;
        },
        (error: Error) => {
            if (!(error instanceof LoaderCancelled)) isUnreadable.value = true;
        },
    );
}

watch(
    () => props.recordKey,
    () => {
        terminal.value = null;
        read();
    },
    { immediate: true },
);
const page = usePage();
watch(() => page.props.chat, read);
</script>

<template>
    <div class="flex min-h-0 flex-1 flex-col" :data-agent-terminal="recordKey">
        <SidePanelHeader icon="term" title="Terminal" :subline="subline" @close="emit('close')" />
        <template v-if="isUnreadable">
            <EmptyState role="alert" density="panel" title="The terminal could not be read" text="Please try again.">
                <Button size="small" @click="read">Try again</Button>
            </EmptyState>
        </template>
        <template v-else-if="terminal === null">
            <SkeletonLines :count="6" label="Reading the terminal" />
        </template>
        <template v-else-if="terminal.commands.length === 0">
            <EmptyState
                density="panel"
                title="No commands yet"
                :text="`Commands ${terminal.agentName} runs will appear here.`"
            />
        </template>
        <template v-else>
            <TerminalScreen data-terminal-log>
                <ul class="py-2">
                    <template v-for="command in terminal.commands" :key="command.runId">
                        <TerminalCommandLine :command="command" />
                    </template>
                </ul>
            </TerminalScreen>
        </template>
    </div>
</template>
