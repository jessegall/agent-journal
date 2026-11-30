<script setup lang="ts">
import { router } from '@inertiajs/vue3';
import AgentTerminal from '@library/AgentTerminal';
import Button from '@library/Button';
import TerminalControlBar from '@library/TerminalControlBar';
import TerminalHeader from '@library/TerminalHeader';
import { useTerminalController } from '@library/terminalController';
import type { TerminalWindowData } from '@/types/generated';
import { home } from '@/routes';
import { setWindowFields } from '@/framework/windowState';
import { computed, ref, toRef } from 'vue';

/**
 * An agent's terminal on its own page, read only: the page builds the terminal's controller, which reads through the
 * terminal's JSON actions, hands its state to the shared terminal drawing, and always offers the way back to the
 * agent's chat, even when the page was opened directly.
 */
const props = defineProps<TerminalWindowData>();
// A new object per answer, as the page's data prop was.
const data = computed(() => ({ ...props }));

const { presentation, retry, control } = useTerminalController(toRef(() => data.value.agentId), ref(true));
const ownerLabel = ref('Watching');

const backAction = {
    key: 'back',
    label: 'Back to agent chat',
    run: () => {
        setWindowFields('chat.conversation', { agent: data.value.agentId, inbox: undefined });
        router.visit(home.url());
    },
};
</script>

<template>
    <div class="flex flex-col gap-3 p-6">
        <TerminalHeader
            agent-name="Terminal"
            :driver="null"
            :owner="ownerLabel"
            :location="presentation.screen.identity?.containerInstance ? 'Contained session' : ''"
            placement="Own page"
            :main="backAction"
            :secondary="[]"
        />
        <AgentTerminal :presentation="presentation">
            <template #actions="{ state }">
                <TerminalControlBar
                    :control="control"
                    :other-view-controls="presentation.screen.frame?.inputOwner === 'browser' && !control.hasGrant()"
                    :agent-id="data.agentId"
                    :identity="presentation.screen.identity"
                    :menu="presentation.screen.frame?.menu ?? null"
                    @owner="(label: string) => (ownerLabel = label)"
                />
                <template v-if="state === 'not_reporting' || state === 'refused' || state === 'connection_lost'">
                    <Button variant="bordered" size="sm" @click="retry">Retry</Button>
                </template>
            </template>
        </AgentTerminal>
    </div>
</template>
