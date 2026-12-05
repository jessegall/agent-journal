<script setup lang="ts">
import type { AgentSessionListItemData } from "@/generated/types/core";
import { dateTime } from "@shared/format";

/**
 * An agent's Session history tab: every session it ran under, newest first, with what it ran on and when.
 */
defineOptions({ inheritAttrs: false });
defineProps<{ sessionItems: AgentSessionListItemData[] }>();

function periodOf(startedAt: string | null, endedAt: string | null): string {
    const started = startedAt === null ? "" : dateTime(startedAt);

    return endedAt === null ? `${started} · running` : `${started} – ${dateTime(endedAt)}`;
}
</script>

<template>
    <template v-if="sessionItems.length === 0">
        <p class="px-1 py-3 text-small text-text-3">No sessions yet.</p>
    </template>
    <ul class="flex flex-col" data-agent-sessions>
        <template v-for="session in sessionItems" :key="session.id">
            <li class="flex flex-col gap-0.5 border-b border-line px-1 py-2 text-small">
                <span class="text-text">{{ session.driverLabel }} · {{ session.model }} · {{ session.effort }}</span>
                <span class="text-text-3 tabular-nums">{{ periodOf(session.startedAt, session.endedAt) }}</span>
                <span class="font-mono text-badge text-text-3">{{ session.id }}</span>
                <template v-if="session.failure">
                    <span class="text-danger">{{ session.failure }}</span>
                </template>
            </li>
        </template>
    </ul>
</template>
