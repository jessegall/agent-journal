<script setup lang="ts">
import { computed } from "vue";
import BoxButton from "@components/button/BoxButton.vue";
import type { ScriptFlowData } from "@generated/types/scripts";
import { layoutFlow, type FlowNode } from "../../scriptFlowLayout";

/**
 * One handler of a script as a flowchart: its trigger, its statements and its end, joined by lines, an IF with its yes and
 * no side by side. Choosing a box goes to its line.
 */
const props = withDefaults(defineProps<{ flow: ScriptFlowData; width?: number }>(), { width: 404 });
const emit = defineEmits<{ line: [line: number] }>();

const layout = computed(() => layoutFlow(props.flow, props.width));

/** The box's line, as its number alone where there is little room. */
function lineText(node: FlowNode): string {
    return node.width < 150 ? `${node.line}` : `line ${node.line}`;
}

function px(value: number): string {
    return `${value}px`;
}
</script>

<template>
    <div class="overflow-x-auto" data-script-flow>
        <div class="relative" :style="{ width: px(layout.width), height: px(layout.height) }">
            <template v-for="line in layout.lines" :key="line.key">
                <span
                    aria-hidden="true"
                    class="absolute bg-text-4"
                    :style="{ left: px(line.x), top: px(line.y), width: px(line.width), height: px(line.height) }"
                />
            </template>
            <template v-for="label in layout.labels" :key="label.key">
                <span class="absolute text-[10.5px] text-text-3" :style="{ left: px(label.x), top: px(label.y) }">
                    {{ label.text }}
                </span>
            </template>
            <template v-for="node in layout.nodes" :key="node.key">
                <BoxButton
                    class="absolute"
                    :style="{ left: px(node.x), top: px(node.y), width: px(node.width) }"
                    :keyword="node.keyword"
                    :text="node.text"
                    :note="lineText(node)"
                    :round="node.isPill"
                    :quiet="node.keyword === 'END'"
                    :data-script-flow-step="node.line"
                    @click="emit('line', node.line)"
                />
            </template>
        </div>
    </div>
</template>
