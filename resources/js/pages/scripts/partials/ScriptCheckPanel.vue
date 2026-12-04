<script setup lang="ts">
import Button from "@components/button/Button.vue";
import Chip from "@components/display/Chip.vue";
import EmptyState from "@components/feedback/EmptyState.vue";
import StatusBanner from "@components/feedback/StatusBanner.vue";
import type { ProfileDraftData } from "@generated/types/scripts";
import ScriptFlowchart from "./ScriptFlowchart.vue";
import { fillText } from "@shared/fillText";

defineProps<{
    draft: ProfileDraftData;
    diagnostics: ProfileDraftData["diagnostics"];
    texts: Record<string, string>;
    status: string;
    isChecked: boolean;
    isFailed: boolean;
    selectedLine: number;
}>();
const emit = defineEmits<{ selectLine: [line: number]; retry: [] }>();
</script>

<template>
    <section class="border-b border-line px-4 pt-1 pb-3">
        <h2 class="mb-2 text-body font-semibold">{{ texts.check }}</h2>
        <StatusBanner v-if="isFailed" :title="status" :detail="texts.checkFailedDetail" tone="danger">
            <template #actions><Button size="sm" variant="bordered" @click="emit('retry')">{{ texts.checkAgain }}</Button></template>
        </StatusBanner>
        <StatusBanner v-else-if="!diagnostics.length" :title="status" :detail="isChecked ? texts.cleanDetail : undefined" :tone="isChecked ? 'success' : 'info'" />
        <ul v-else :aria-label="status" class="divide-y divide-line overflow-hidden rounded-menu border border-line bg-bg">
            <li v-for="(problem, index) in diagnostics" :key="index">
                <Button variant="bare" class="flex w-full items-start gap-2 p-2 text-left hover:bg-hover"
                    :aria-current="selectedLine === problem.line ? 'location' : undefined"
                    @click="emit('selectLine', problem.line)">
                    <span class="w-10 shrink-0 font-mono text-small text-text-3">{{ problem.line }}:{{ problem.column }}</span>
                    <span class="flex flex-wrap items-center gap-1.5 text-field">
                        <Chip variant="danger"><code>{{ problem.code }}</code></Chip>
                        {{ problem.message }}
                    </span>
                </Button>
            </li>
        </ul>
    </section>
    <section class="p-4">
        <h2 class="text-body font-semibold">{{ texts.flow }}</h2>
        <p class="mb-3 text-small text-text-3">{{ texts.flowDetail }}</p>
        <ScriptFlowchart v-if="isChecked && draft.flowchart" :flowchart="draft.flowchart" :mermaid-label="texts.mermaid"
            :line-label="(line) => fillText(texts.line, { line })" @select-line="emit('selectLine', $event)" />
        <EmptyState v-else density="panel" class="min-h-40 rounded-menu border border-dashed border-border-2" :title="texts.noFlow" />
    </section>
</template>
