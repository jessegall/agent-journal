<script setup lang="ts">
import { computed, ref, watch } from "vue";
import IconButton from "@components/button/IconButton.vue";
import PanZoomArea from "@components/layout/PanZoomArea.vue";
import type { ScriptCompilationData } from "@generated/types/scripts";
import { layoutFlow } from "../../scriptFlowLayout";
import ScriptFlowChart from "./ScriptFlowChart.vue";
import { translate } from "@shared/translate";

/**
 * The editor's Flow tab: the flowchart of every handler under each other, in an area to move and zoom, beside the editor or
 * large in its place. Choosing a box goes to its line.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    compilation: ScriptCompilationData;
    isLarge: boolean;
}>();

defineOptions({
    inheritAttrs: false,
});

const emit = defineEmits<{
    line: [line: number];
    large: [isLarge: boolean];
}>();

const CHART_WIDTH = 404;
const LARGE_CHART_WIDTH = 720;
const CHART_GAP = 40;

// ----------[ State ]----------

const lastFlows = ref(props.compilation.flows);

// ----------[ Computed ]----------

const hasProblems = computed(() => props.compilation.problems.length > 0);
const isKeptFlow = computed(() => hasProblems.value && lastFlows.value.length > 0);

const layouts = computed(() => {
    const chartWidth = props.isLarge ? LARGE_CHART_WIDTH : CHART_WIDTH;

    return lastFlows.value.map((flow) => ({ flow, layout: layoutFlow(flow, chartWidth) }));
});

const width = computed(() => Math.max(...layouts.value.map(({ layout }) => layout.width)));

const height = computed(() =>
    layouts.value.reduce((total, { layout }) => total + layout.height + CHART_GAP, -CHART_GAP),
);

// ----------[ Watchers ]----------

watch(
    () => props.compilation.flows,
    (flows) => {
        if (!hasProblems.value) lastFlows.value = flows;
    },
);
</script>

<template>
    <div class="flex min-h-0 flex-1 flex-col" data-script-flow-panel>
        <template v-if="isKeptFlow">
            <p class="flex-none border-b border-line px-4 py-2 text-small text-text-2" role="status">
                {{ translate("scripts.frontend.reader.flow_panel.from_before_the_problem") }}
            </p>
        </template>
        <template v-if="lastFlows.length === 0">
            <p
                class="flex flex-1 items-center justify-center p-6 text-center text-field text-text-3"
                data-script-no-flow
            >
                {{
                    hasProblems
                        ? translate("scripts.frontend.reader.flow_panel.the_flow_shows_once_the_problems")
                        : translate("scripts.frontend.reader.flow_panel.the_flow_shows_once_the_script")
                }}
            </p>
        </template>
        <template v-else>
            <PanZoomArea
                :key="isLarge ? 'large' : 'beside'"
                :width="width"
                :height="height"
                :label="translate('scripts.frontend.reader.flow_panel.flow_of_the_script')"
            >
                <div
                    class="flex flex-col items-center"
                    :class="{ 'opacity-45': isKeptFlow }"
                    :style="{ gap: `${CHART_GAP}px` }"
                >
                    <template v-for="{ flow, layout } in layouts" :key="flow.line">
                        <ScriptFlowChart :layout="layout" @line="(line) => emit('line', line)" />
                    </template>
                </div>
                <template #tools>
                    <div class="flex py-0.5 pr-0.5">
                        <IconButton
                            :icon="isLarge ? 'restore' : 'pop-out'"
                            size="sm"
                            :label="
                                isLarge
                                    ? translate('scripts.frontend.reader.flow_panel.show_beside_the_script')
                                    : translate('scripts.frontend.reader.flow_panel.show_large')
                            "
                            data-script-flow-large
                            @click="emit('large', !isLarge)"
                        />
                    </div>
                </template>
            </PanZoomArea>
        </template>
    </div>
</template>
