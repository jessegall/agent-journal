<script setup lang="ts">
import { computed, ref, watch } from "vue";
import Icon from "@components/icon/Icon.vue";
import ListItem from "@components/list/ListItem.vue";
import type { ScriptCompilationData } from "@generated/types/scripts";
import ScriptFlowChart from "./ScriptFlowChart.vue";

/**
 * The editor's Check tab: whether the script is right, or each problem with its line, and under it the flowchart of every
 * handler. Choosing a problem or a box goes to its line.
 */
defineOptions({ inheritAttrs: false });
const props = defineProps<{ compilation: ScriptCompilationData }>();
const emit = defineEmits<{ line: [line: number] }>();

const problemCount = computed(() => props.compilation.problems.length);
// The flow of the last text without problems stays in view, dimmed, while there are problems.
const lastFlows = ref(props.compilation.flows);
watch(
    () => props.compilation.flows,
    (flows) => {
        if (problemCount.value === 0) lastFlows.value = flows;
    },
);
const isKeptFlow = computed(() => problemCount.value > 0 && lastFlows.value.length > 0);
const title = computed(() => {
    if (problemCount.value === 0) return "No problems found";

    return problemCount.value === 1 ? "1 problem" : `${problemCount.value} problems`;
});
</script>

<template>
    <div class="flex min-h-0 flex-1 flex-col overflow-y-auto" data-script-compilation>
        <section class="border-b border-line p-4 pb-3">
            <h3 class="mb-2 text-body font-semibold">Check</h3>
            <div class="flex gap-2 text-field" :class="problemCount === 0 ? 'text-tone-good' : 'text-danger'">
                <Icon :name="problemCount === 0 ? 'tick' : 'warning'" :size="14" class="mt-px flex-none" />
                <div class="flex flex-col gap-0.5">
                    <span class="font-medium" :data-script-no-problems="problemCount === 0 ? '' : undefined">{{
                        title
                    }}</span>
                    <span class="text-small text-text-2">{{
                        problemCount === 0
                            ? "What runs is what you saved last."
                            : "Your text is kept as it is. Choose a problem to go to its line."
                    }}</span>
                </div>
            </div>
            <template v-if="problemCount > 0">
                <ul
                    class="mt-2.5 flex flex-col overflow-hidden rounded-field border border-border-2 bg-bg"
                    data-script-problems
                >
                    <template v-for="problem in compilation.problems" :key="`${problem.line}-${problem.message}`">
                        <li>
                            <ListItem variant="two" @click="emit('line', problem.line)">
                                <template #title
                                    ><span class="whitespace-normal">{{ problem.message }}</span></template
                                >
                                <template v-if="problem.line > 0" #subline>Line {{ problem.line }}</template>
                            </ListItem>
                        </li>
                    </template>
                </ul>
            </template>
        </section>
        <section class="flex flex-1 flex-col gap-4 p-4">
            <div>
                <h3 class="mb-1 text-body font-semibold">Flow</h3>
                <p class="text-small text-text-3">
                    {{
                        isKeptFlow
                            ? "From before the problem. It changes once the script is right again."
                            : "What happens, step by step. Choose a step to go to its line."
                    }}
                </p>
            </div>
            <template v-if="lastFlows.length === 0">
                <div
                    class="flex h-50 items-center justify-center rounded-field border border-dashed border-border-2 px-6 text-center text-field text-text-3"
                    data-script-no-flow
                >
                    {{
                        problemCount === 0
                            ? "The flow shows once the script does something."
                            : "The flow shows once the problems are solved."
                    }}
                </div>
            </template>
            <template v-for="flow in lastFlows" :key="flow.line">
                <ScriptFlowChart
                    :flow="flow"
                    :class="{ 'opacity-45': isKeptFlow }"
                    @line="(line) => emit('line', line)"
                />
            </template>
        </section>
    </div>
</template>
