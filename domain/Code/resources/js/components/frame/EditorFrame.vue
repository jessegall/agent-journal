<script setup lang="ts">
import { computed, onBeforeUnmount, onMounted, ref, useTemplateRef } from "vue";
import Splitter from "@components/layout/Splitter.vue";
import { translate } from "@shared/translate";
import { PHONE_WIDTH, useMediaMatch } from "@shared/useMediaMatch";
import {
    firstSizeOf,
    LEAST_SIZE,
    withPanelMoved,
    withPanelPressed,
    withPlaceFolded,
    withSize,
    type EditorLayout,
    type PlaceName,
} from "../../editorLayout";
import type { EditorPanel } from "./editorPanel";
import EditorPlace from "./EditorPlace.vue";
import EditorRail from "./EditorRail.vue";

/**
 * The editor on the whole screen: a bar on top, the rail, the panels where the layout puts them around the code, and the
 * status line. On a phone an open panel lies over the code.
 */

// ----------[ Types ]----------

type Edge = { place: PlaceName; axis: "x" | "y"; span: number; ratio: number; first: number };

// ----------[ Setup ]----------

const props = defineProps<{
    panels: EditorPanel[];
}>();

defineSlots<{
    bar?: () => unknown;
    default?: () => unknown;
    status?: () => unknown;
    panel?: (props: { panel: string }) => unknown;
    head?: (props: { panel: string }) => unknown;
}>();

const emit = defineEmits<{
    reset: [];
}>();

const layout = defineModel<EditorLayout>({ required: true });

// ----------[ State ]----------

const area = useTemplateRef<HTMLElement>("area");
const width = ref(window.innerWidth);
const height = ref(window.innerHeight);
const observer = new ResizeObserver(measure);

// ----------[ Composables ]----------

const isPhone = useMediaMatch(PHONE_WIDTH);

// ----------[ Computed ]----------

const sizes = computed(() => ({ left: sizeOf("left"), right: sizeOf("right"), bottom: sizeOf("bottom") }));

const edges = computed(() => {
    const { left, right, bottom } = sizes.value;
    const first = (place: PlaceName) => firstSizeOf(place, window.innerWidth);

    const all: Edge[] = [
        { place: "left", axis: "x", span: width.value, ratio: left / width.value, first: first("left") / width.value },
        edgeBefore("right", "x", width.value, right),
        edgeBefore("bottom", "y", height.value, bottom),
    ];

    return all.filter(({ place }) => isShown(place) && !isPhone.value);
});

const sideEdges = computed(() => edges.value.filter(({ axis }) => axis === "x"));
const bottomEdge = computed(() => edges.value.find(({ axis }) => axis === "y"));

// ----------[ Lifecycle ]----------

onMounted(() => {
    if (area.value) observer.observe(area.value);

    measure();
});

onBeforeUnmount(() => observer.disconnect());

// ----------[ Methods ]----------

function measure(): void {
    width.value = area.value?.clientWidth || window.innerWidth;
    height.value = area.value?.clientHeight || window.innerHeight;
}

function edgeBefore(place: PlaceName, axis: Edge["axis"], span: number, size: number): Edge {
    return { place, axis, span, ratio: 1 - size / span, first: 1 - firstSizeOf(place, window.innerWidth) / span };
}

function isShown(place: PlaceName): boolean {
    const { front, isFolded } = layout.value[place];

    return !isFolded && props.panels.some(({ key }) => key === front);
}

function sizeOf(place: PlaceName): number {
    const room = place === "bottom" ? height.value : width.value;
    const size = layout.value[place].size ?? firstSizeOf(place, window.innerWidth);

    return Math.max(LEAST_SIZE, Math.min(size, room - LEAST_SIZE));
}

function resize(place: PlaceName, ratio: number): void {
    const span = place === "bottom" ? height.value : width.value;

    layout.value = withSize(layout.value, place, span * (place === "left" ? ratio : 1 - ratio));
}

function styleOf(place: PlaceName): Record<string, string> {
    if (isPhone.value) return {};

    return { [place === "bottom" ? "height" : "width"]: `${sizes.value[place]}px` };
}

function edgeLabelOf(place: PlaceName): string {
    const panel = props.panels.find(({ key }) => key === layout.value[place].front);

    return translate("code.frontend.panels.edge", { panel: panel?.label });
}

function press(panel: string): void {
    layout.value = withPanelPressed(layout.value, panel);
}
</script>

<template>
    <div class="flex h-full min-h-0 flex-col bg-bg text-text" data-editor-frame>
        <header class="flex h-11 flex-none items-center gap-1 border-b border-line px-2 text-body">
            <slot name="bar" />
        </header>
        <div class="flex min-h-0 flex-1">
            <EditorRail :layout="layout" :panels="panels" @press="press" />
            <div ref="area" class="relative flex min-w-0 flex-1">
                <template v-for="side in ['left', 'code', 'right'] as const" :key="side">
                    <template v-if="side === 'code'">
                        <div class="relative flex min-h-0 min-w-0 flex-1 flex-col">
                            <div class="min-h-0 min-w-0 flex-1"><slot /></div>
                            <template v-if="isShown('bottom')">
                                <div
                                    class="flex-none border-t border-line max-[760px]:absolute max-[760px]:inset-0 max-[760px]:z-(--z-strip)"
                                    :style="styleOf('bottom')"
                                >
                                    <EditorPlace
                                        place="bottom"
                                        :content="layout.bottom"
                                        :panels="panels"
                                        @choose="(panel) => (layout = withPanelPressed(layout, panel))"
                                        @move="(panel, to) => (layout = withPanelMoved(layout, panel, to))"
                                        @fold="layout = withPlaceFolded(layout, 'bottom')"
                                        @reset="emit('reset')"
                                    >
                                        <template #default="{ panel }"><slot name="panel" :panel="panel" /></template>
                                        <template #head="{ panel }"><slot name="head" :panel="panel" /></template>
                                    </EditorPlace>
                                </div>
                            </template>
                            <template v-if="bottomEdge">
                                <Splitter
                                    :model-value="bottomEdge.ratio"
                                    axis="y"
                                    :span="bottomEdge.span"
                                    :first-ratio="bottomEdge.first"
                                    :aria-label="edgeLabelOf('bottom')"
                                    @update:model-value="(ratio) => resize('bottom', ratio)"
                                />
                            </template>
                        </div>
                    </template>
                    <template v-else-if="isShown(side)">
                        <div
                            class="flex-none border-line max-[760px]:absolute max-[760px]:inset-0 max-[760px]:z-(--z-strip)"
                            :class="side === 'left' ? 'border-r' : 'border-l'"
                            :style="styleOf(side)"
                        >
                            <EditorPlace
                                :place="side"
                                :content="layout[side]"
                                :panels="panels"
                                @choose="(panel) => (layout = withPanelPressed(layout, panel))"
                                @move="(panel, to) => (layout = withPanelMoved(layout, panel, to))"
                                @fold="layout = withPlaceFolded(layout, side)"
                                @reset="emit('reset')"
                            >
                                <template #default="{ panel }"><slot name="panel" :panel="panel" /></template>
                                <template #head="{ panel }"><slot name="head" :panel="panel" /></template>
                            </EditorPlace>
                        </div>
                    </template>
                </template>
                <template v-for="edge in sideEdges" :key="edge.place">
                    <Splitter
                        :model-value="edge.ratio"
                        axis="x"
                        :span="edge.span"
                        :first-ratio="edge.first"
                        :aria-label="edgeLabelOf(edge.place)"
                        @update:model-value="(ratio) => resize(edge.place, ratio)"
                    />
                </template>
            </div>
        </div>
        <footer
            class="flex h-6.5 flex-none items-center gap-4 overflow-hidden border-t border-line px-3 text-small whitespace-nowrap text-text-3"
            data-editor-status
        >
            <slot name="status" />
        </footer>
    </div>
</template>
