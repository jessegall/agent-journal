<script setup lang="ts">
import Button from "@components/button/Button.vue";
import Chip from "@components/display/Chip.vue";
import EmptyState from "@components/feedback/EmptyState.vue";
import StatusBanner from "@components/feedback/StatusBanner.vue";
import type { ProfileDraftData } from "@generated/types/profiles";
import { ScriptFlowchart } from "@domain/scripts/exports/components";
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
        <template v-if="isFailed">
            <StatusBanner :title="status" :detail="texts.checkFailedDetail" tone="danger">
                <template #actions
                    ><Button size="sm" variant="bordered" @click="emit('retry')">{{
                        texts.checkAgain
                    }}</Button></template
                >
            </StatusBanner>
        </template>
        <template v-else-if="!diagnostics.length">
            <StatusBanner
                :title="status"
                :detail="isChecked ? texts.cleanDetail : undefined"
                :tone="isChecked ? 'success' : 'info'"
            />
        </template>
        <template v-else>
            <ul :aria-label="status" class="divide-y divide-line overflow-hidden rounded-menu border border-line bg-bg">
                <template v-for="(problem, index) in diagnostics" :key="index">
                    <li>
                        <Button
                            variant="bare"
                            class="flex w-full items-start gap-2 p-2 text-left hover:bg-hover"
                            :aria-current="selectedLine === problem.line ? 'location' : undefined"
                            @click="emit('selectLine', problem.line)"
                        >
                            <span class="w-10 shrink-0 font-mono text-small text-text-3"
                                >{{ problem.line }}:{{ problem.column }}</span
                            >
                            <span class="flex flex-wrap items-center gap-1.5 text-field">
                                <Chip variant="danger"
                                    ><code>{{ problem.code }}</code></Chip
                                >
                                {{ problem.message }}
                            </span>
                        </Button>
                    </li>
                </template>
            </ul>
        </template>
    </section>
    <section class="p-4">
        <h2 class="text-body font-semibold">{{ texts.flow }}</h2>
        <p class="mb-3 text-small text-text-3">{{ texts.flowDetail }}</p>
        <template v-if="isChecked && draft.flowchart">
            <ScriptFlowchart
                :flowchart="draft.flowchart"
                :line-label="(line) => fillText(texts.line, { line })"
                @select-line="emit('selectLine', $event)"
            />
        </template>
        <template v-else>
            <EmptyState
                density="panel"
                class="min-h-40 rounded-menu border border-dashed border-border-2"
                :title="texts.noFlow"
            />
        </template>
    </section>
</template>
