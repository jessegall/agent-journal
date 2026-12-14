<script setup lang="ts">
import PageActionButton from "@components/button/PageActionButton.vue";
import type { AgentChangesData } from "@/generated/types/core";

/**
 * One agent whose files would change after publishing, with each file's path, change, size and the lines that change.
 */

// ----------[ Setup ]----------

defineProps<{
    agent: AgentChangesData;
}>();
</script>

<template>
    <section class="space-y-2" data-agent-changes>
        <header class="flex items-center gap-3 text-small">
            <h3 class="font-medium text-text" v-text="agent.name" />
            <template v-if="agent.note">
                <span class="text-text-3" data-agent-note>{{ agent.note }}</span>
            </template>
        </header>
        <template v-if="agent.failure">
            <p class="flex items-center gap-3 text-small text-danger" data-delivery-failure>
                <span class="flex-1">{{ agent.failure }}</span>
                <template v-if="agent.retry">
                    <PageActionButton :action="agent.retry" />
                </template>
            </p>
        </template>
        <ul class="space-y-2">
            <template v-for="file in agent.files" :key="file.path">
                <li class="rounded-field border border-line" data-file-change>
                    <p class="flex items-center gap-3 border-b border-line px-3 py-2 text-small">
                        <span class="flex-1 font-mono text-text" v-text="file.path" />
                        <span class="text-text-3">{{ file.change }}</span>
                        <span class="text-text-3">{{ file.size }}</span>
                    </p>
                    <pre
                        class="max-h-64 overflow-auto px-3 py-2 text-small whitespace-pre-wrap text-text-2"
                        v-text="file.lines"
                    />
                </li>
            </template>
        </ul>
    </section>
</template>
