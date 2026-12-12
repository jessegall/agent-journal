<script setup lang="ts">
import Button from "@components/button/Button.vue";
import type { ScriptFlowStepData } from "@generated/types/scripts";

/**
 * The steps of a script's flow in order, an IF with its yes and no branches side by side; choosing a step goes to its
 * line.
 */
defineProps<{ steps: ScriptFlowStepData[] }>();
const emit = defineEmits<{ line: [line: number] }>();
</script>

<template>
    <ol class="flex flex-col items-center gap-3" data-script-flow-steps>
        <template v-for="step in steps" :key="`${step.line}-${step.keyword}`">
            <li class="flex flex-col items-center gap-3">
                <Button variant="bordered" :data-script-flow-step="step.line" @click="emit('line', step.line)">
                    <span class="font-mono font-semibold text-brand">{{ step.keyword }}</span>
                    <span class="max-w-48 truncate font-mono">{{ step.text }}</span>
                    <span class="text-text-3">line {{ step.line }}</span>
                </Button>
                <template v-if="step.keyword === 'IF'">
                    <div class="flex items-start gap-6">
                        <div class="flex flex-col items-center gap-2">
                            <span class="text-small text-text-3">yes</span>
                            <ScriptFlowSteps :steps="step.yes" @line="(line) => emit('line', line)" />
                        </div>
                        <div class="flex flex-col items-center gap-2">
                            <span class="text-small text-text-3">no</span>
                            <ScriptFlowSteps :steps="step.no" @line="(line) => emit('line', line)" />
                        </div>
                    </div>
                </template>
            </li>
        </template>
    </ol>
</template>
