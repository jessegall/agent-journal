<script setup lang="ts">
import { provideChatScrollScopes } from "../../composables/useChatScrollScopes";
import { computed } from "vue";
import EmptyState from "@components/feedback/EmptyState.vue";
import SidePanelHeader from "@components/reader/SidePanelHeader.vue";
import TerminalScreen from "@components/display/TerminalScreen.vue";
import type { AgentTerminalData } from "@generated/types/chat";
import TerminalCommandLine from "./TerminalCommandLine.vue";

/**
 * An agent's terminal as it was sent: each command it ran on one line, oldest first, opening to what it printed.
 */
defineOptions({ inheritAttrs: false });
provideChatScrollScopes();
const props = defineProps<{ terminal: AgentTerminalData }>();
const emit = defineEmits<{ close: [] }>();
const subline = computed(() => `Commands ${props.terminal.agentName} ran`);
</script>

<template>
    <SidePanelHeader icon="term" title="Terminal" :subline="subline" @close="emit('close')" />
    <template v-if="terminal.commands.length === 0">
        <EmptyState density="panel" title="No commands yet" :text="`Commands ${terminal.agentName} runs will appear here.`" />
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
</template>
