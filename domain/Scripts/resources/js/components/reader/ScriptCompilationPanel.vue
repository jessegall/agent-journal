<script setup lang="ts">
import Button from "@components/button/Button.vue";
import type { ScriptCompilationData } from "@generated/types/scripts";
import ScriptFlowSteps from "./ScriptFlowSteps.vue";

/**
 * The editor's Check tab: the problems the check of the working copy found, or that it compiles, and the flow of each
 * handler drawn from the compiled script; choosing a problem or a step goes to its line.
 */
defineOptions({ inheritAttrs: false });
defineProps<{ compilation: ScriptCompilationData }>();
const emit = defineEmits<{ line: [line: number] }>();
</script>

<template>
    <div class="flex min-h-0 flex-1 flex-col overflow-y-auto" data-script-compilation>
        <section class="flex flex-col gap-2 border-b border-line p-4">
            <h3 class="text-small font-semibold">Check</h3>
            <template v-if="compilation.problems.length === 0">
                <p class="text-small text-tone-good" data-script-no-problems>No problems found</p>
                <p class="text-small text-text-2">The script compiles. Save it to make it the script that runs.</p>
            </template>
            <template v-else>
                <ul class="flex flex-col gap-1" data-script-problems>
                    <template v-for="problem in compilation.problems" :key="`${problem.line}-${problem.message}`">
                        <li>
                            <Button variant="danger" size="sm" @click="emit('line', problem.line)">
                                <template v-if="problem.line > 0">Line {{ problem.line }}: </template
                                >{{ problem.message }}
                            </Button>
                        </li>
                    </template>
                </ul>
            </template>
        </section>
        <template v-for="flow in compilation.flows" :key="flow.line">
            <section class="flex flex-col gap-3 p-4" data-script-flow>
                <div class="flex items-baseline justify-between">
                    <h3 class="text-small font-semibold">Flow</h3>
                    <span class="font-mono text-small text-text-3">ON {{ flow.trigger }}</span>
                </div>
                <p class="text-small text-text-2">Drawn from the compiled script. Click a step to go to its line.</p>
                <ScriptFlowSteps :steps="flow.steps" @line="(line) => emit('line', line)" />
            </section>
        </template>
    </div>
</template>
