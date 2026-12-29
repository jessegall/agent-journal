<script setup lang="ts">
import PageHeader from "@components/reader/PageHeader.vue";
import { AgentTalk, StartedAgentActivity } from "@domain/chat/exports/agentWork";
import type { StartedAgentActivityData, TalkMessageData } from "@generated/types/chat";

/** What one agent did and wrote, live. */

// ----------[ Setup ]----------

defineProps<{ title: string; agentActivity: StartedAgentActivityData[]; agentTalk: TalkMessageData[] }>();

defineOptions({ inheritAttrs: false });
</script>

<template>
    <div class="flex h-full min-h-0 flex-col">
        <PageHeader :title="title" />
        <div class="min-h-0 flex-1 overflow-y-auto" scroll-region>
            <StartedAgentActivity :activity="agentActivity" />
            <AgentTalk :messages="agentTalk" :lit-id="null" />
        </div>
    </div>
</template>
