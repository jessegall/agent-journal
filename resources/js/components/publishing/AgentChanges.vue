<script setup lang="ts">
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
        <h3 class="text-small font-medium text-text" v-text="agent.name" />
        <ul class="space-y-2">
            <template v-for="file in agent.files" :key="file.path">
                <li class="rounded-field border border-line" data-file-change>
                    <p class="flex items-center gap-3 border-b border-line px-3 py-2 text-small">
                        <span class="flex-1 font-mono text-text" v-text="file.path" />
                        <span class="text-text-3">{{ file.change }}</span>
                        <span class="text-text-3">{{ file.size }}</span>
                    </p>
                    <pre class="max-h-64 overflow-auto px-3 py-2 text-small whitespace-pre-wrap text-text-2" v-text="file.lines" />
                </li>
            </template>
        </ul>
    </section>
</template>
