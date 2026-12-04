<script setup lang="ts">
import type { FlowGraphData } from "@generated/types/scripts";
import { VueFlow, type Edge, type Node } from "@vue-flow/core";
import "@vue-flow/core/dist/style.css";
import "@vue-flow/core/dist/theme-default.css";
import { computed } from "vue";

/**
 * The read-only flowchart of a compiled script: each step a box placed by the rank and order the journal gives it,
 * joined by right-angled lines. Choosing a node selects its source line; nothing runs.
 */
const props = defineProps<{ flowchart: FlowGraphData; lineLabel: (line: number) => string }>();

const emit = defineEmits<{ selectLine: [line: number] }>();

const nodes = computed<Node[]>(() =>
    props.flowchart.nodes.map((node) => ({
        id: node.id,
        position: { x: node.order * 260, y: node.rank * 96 },
        data: { label: node.line === null ? node.label : `${node.label} · ${props.lineLabel(node.line)}` },
        class: `script-node script-node-${node.type}`,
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
:deep(.vue-flow__edge-textbg) { fill: var(--color-bg); }
:deep(.vue-flow__edge-text) { fill: var(--color-text-2); }
</style>
