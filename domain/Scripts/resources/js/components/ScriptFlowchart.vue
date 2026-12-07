<script setup lang="ts">
import type { ScriptTraceStep } from "@generated/types/scripts";
import type { FlowGraphData } from "@generated/types/scripts";
import { VueFlow, type Edge, type Node } from "@vue-flow/core";
import "@vue-flow/core/dist/style.css";
import "@vue-flow/core/dist/theme-default.css";
import { computed } from "vue";

/**
 * The read-only flowchart of a compiled script: each step a box placed by the rank and order the journal gives it,
 * joined by right-angled lines. Choosing a node selects its source line; nothing runs.
 */
const props = defineProps<{
    flowchart: FlowGraphData;
    lineLabel: (line: number) => string;
    path?: ScriptTraceStep[];
}>();
const active = computed(() => props.path?.at(-1));
const visited = computed(() => new Set(props.path?.map(({ node }) => node)));

const emit = defineEmits<{ selectLine: [line: number] }>();

const nodes = computed<Node[]>(() =>
    props.flowchart.nodes.map((node) => ({
        id: node.id,
        position: { x: node.order * 260, y: node.rank * 96 },
        data: { label: node.line === null ? node.label : `${node.label} · ${props.lineLabel(node.line)}` },
        class: [
            `script-node script-node-${node.type}`,
            visited.value.has(node.id) ? "script-node-visited" : "",
            active.value?.node === node.id ? "script-node-active" : "",
        ].join(" "),
    })),
);

function chooseNode(id: string): void {
    const line = props.flowchart.nodes.find((node) => node.id === id)?.line;

    if (line !== undefined && line !== null) {
        emit("selectLine", line);
    }
}

const edges = computed<Edge[]>(() =>
    props.flowchart.edges.map((edge, index) => ({
        id: `${edge.from}-${edge.port}-${index}`,
        source: edge.from,
        target: edge.to,
        type: "smoothstep",
        label: edge.port,
        animated: active.value?.node === edge.from && active.value.port === edge.port,
        class: props.path?.some((step) => step.node === edge.from && step.port === edge.port)
            ? "script-edge-visited"
            : undefined,
    })),
);
</script>

<template>
    <section class="flex flex-col gap-2">
        <div class="h-80 overflow-hidden rounded-menu border border-border-2 bg-bg">
            <VueFlow
                :nodes="nodes"
                :edges="edges"
                :nodes-draggable="false"
                :nodes-connectable="false"
                :elements-selectable="false"
                fit-view-on-init
                @node-click="(event) => chooseNode(event.node.id)"
            />
        </div>
    </section>
</template>

<style scoped>
:deep(.vue-flow__node-default) {
    width: auto;
    min-width: 120px;
    max-width: 240px;
    padding: 6px 10px;
    border: 1px solid var(--color-border-2);
    border-radius: 6px;
    box-shadow: none;
    background: var(--color-bg);
    color: var(--color-text);
    font-family: var(--font-mono);
    font-size: 12px;
}
:deep(.vue-flow__edge-path) { stroke: var(--color-border-3); }
:deep(.script-node-visited) { border-color: var(--color-tone-good); }
:deep(.script-node-active) {
    background: color-mix(in srgb, var(--color-tone-good) 16%, var(--color-bg));
    outline: 2px solid var(--color-tone-good);
    outline-offset: 2px;
}
:deep(.script-edge-visited .vue-flow__edge-path) { stroke: var(--color-tone-good); stroke-width: 2; }
@media (prefers-reduced-motion: reduce) {
    :deep(.vue-flow__edge.animated .vue-flow__edge-path) { animation: none; }
}
:deep(.vue-flow__edge-textbg) { fill: var(--color-bg); }
:deep(.vue-flow__edge-text) { fill: var(--color-text-2); }
</style>
