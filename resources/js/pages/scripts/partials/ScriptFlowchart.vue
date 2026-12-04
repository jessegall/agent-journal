<script setup lang="ts">
import NativeDisclosure from "@components/layout/NativeDisclosure.vue";
import type { FlowGraphData } from "@generated/types/scripts";
import { VueFlow, type Edge, type Node } from "@vue-flow/core";
import "@vue-flow/core/dist/style.css";
import { computed } from "vue";

/**
 * The read-only flowchart of a compiled script, placed by the rank and order the journal gives each node, with the
 * same graph as Mermaid text to copy. Choosing a node selects its source line; nothing runs.
 */
const props = defineProps<{ flowchart: FlowGraphData; mermaidLabel: string; lineLabel: (line: number) => string }>();

const emit = defineEmits<{ selectLine: [line: number] }>();

const nodes = computed<Node[]>(() =>
    props.flowchart.nodes.map((node) => ({
        id: node.id,
        position: { x: node.order * 215, y: node.rank * 68 },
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
        <NativeDisclosure>
            <template #summary>{{ mermaidLabel }}</template>
            <pre class="overflow-x-auto rounded bg-bg-2 p-2 font-mono text-small">{{ flowchart.mermaid }}</pre>
        </NativeDisclosure>
    </section>
</template>

<style scoped>
:deep(.vue-flow__node-default) {
    border-color: var(--color-border-2);
    border-radius: 6px;
    background: var(--color-bg);
    color: var(--color-text);
    font-family: var(--font-mono);
    font-size: 12px;
}
:deep(.vue-flow__edge-path) { stroke: var(--color-border-3); }
:deep(.vue-flow__edge-textbg) { fill: var(--color-bg); }
:deep(.vue-flow__edge-text) { fill: var(--color-text-2); }
</style>
