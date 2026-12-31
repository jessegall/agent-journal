<script setup lang="ts">
import { computed, ref } from "vue";
import DialogRoot from "@components/dialog/DialogRoot.vue";
import Icon from "@components/icon/Icon.vue";
import ChartFigure from "@components/reading/chart/ChartFigure.vue";
import ChartSkeleton from "@components/reading/chart/ChartSkeleton.vue";
import ChartTable from "@components/reading/chart/ChartTable.vue";
import { newChartView } from "@components/reading/chart/chartView";
import { chartHeadOf, chartIn, type ChartProblem } from "@components/reading/chartText";
import { translate } from "@shared/translate";

/**
 * The chart a text describes. While it is being written it is a grey frame under its title, and one that cannot be drawn
 * is its table as written with why.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    code: string;
    isWriting?: boolean;
}>();

// ----------[ State ]----------

const view = newChartView();
const isLarge = ref(false);

// ----------[ Computed ]----------

const reading = computed(() => chartIn(props.code));
const head = computed(() => (props.isWriting ? chartHeadOf(props.code) : null));

const columns = computed(() => {
    const { chart, rows } = reading.value;

    return chart ? chart.names.length : Math.max(1, (rows?.[0]?.length ?? 4) - 1);
});

// ----------[ Methods ]----------

function whyOf(problem: ChartProblem): string {
    if (problem.reason === "type" && problem.written === "") {
        return translate("core.frontend.reading.chart.problem.empty");
    }

    if (problem.reason === "units" && (problem.written === "" || problem.other === "")) {
        return translate("core.frontend.reading.chart.problem.unit", { written: problem.written || problem.other });
    }

    return translate(
        `core.frontend.reading.chart.problem.${problem.reason}`,
        "written" in problem ? { written: problem.written, other: "other" in problem ? problem.other : "" } : {},
    );
}
</script>

<template>
    <div
        class="min-w-0 max-[760px]:[&.reading-code>figure]:-mx-4 max-[760px]:[&.reading-code>figure]:w-auto max-[760px]:[&.reading-code>figure]:rounded-none max-[760px]:[&.reading-code>figure]:border-x-0 max-[760px]:[&.reading-code>figure]:px-4"
        data-chart-block
    >
        <template v-if="head">
            <figure
                class="@container m-0 w-full rounded-[10px] border border-border-2 bg-bg-2 px-3 pb-3 text-[12px] leading-4.5"
                aria-busy="true"
            >
                <h4 class="m-0 pt-2.25 pb-1.75 text-[13px] font-medium text-text">{{ head.title }}</h4>
                <ChartSkeleton :plots="columns" :is-apart="head.isApart" />
            </figure>
        </template>
        <template v-else-if="reading.chart">
            <ChartFigure :chart="reading.chart" :view="view" @large="isLarge = true" />
            <DialogRoot :open="isLarge" @close="isLarge = false">
                <div
                    role="dialog"
                    aria-modal="true"
                    tabindex="-1"
                    class="absolute inset-0 mt-0! flex flex-col overflow-auto bg-bg outline-none"
                    :aria-label="reading.chart.title ?? translate('core.frontend.reading.chart.chart')"
                    data-chart-window
                >
                    <ChartFigure :chart="reading.chart" :view="view" is-full @close="isLarge = false" />
                </div>
            </DialogRoot>
        </template>
        <template v-else>
            <figure
                class="@container m-0 w-full rounded-[10px] border border-border-2 bg-bg-2 px-3 pb-3 text-[12px] leading-4.5 text-text-3"
                data-chart-undrawn
            >
                <h4 class="m-0 min-h-8 pt-2.25 pb-1 text-[13px] font-medium text-text">{{ reading.title }}</h4>
                <template v-if="reading.rows.length > 0">
                    <div class="max-h-80 overflow-auto">
                        <ChartTable :head="reading.rows[0]" :rows="reading.rows.slice(1)" />
                    </div>
                </template>
                <p class="m-0 flex items-center gap-1.5 pt-2 text-text-2" data-chart-why>
                    <Icon name="alert" :size="14" />
                    {{ whyOf(reading.problem) }}
                </p>
            </figure>
        </template>
    </div>
</template>
