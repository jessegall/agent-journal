<script setup lang="ts">
import { Link } from "@inertiajs/vue3";
import { computed } from "vue";
import GhostButton from "@components/button/GhostButton.vue";
import ChartCard from "@components/reading/ChartCard.vue";
import { chartHeadOf, chartSourceOf } from "@components/reading/chartText";
import { chartNumbers } from "@shared/chartNumbers";
import { dateTime } from "@shared/format";
import { translate } from "@shared/translate";

/**
 * A chart whose numbers stand elsewhere: it draws what they read now and draws them again when they change. One that
 * cannot be drawn says why.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    code: string;
}>();

const source = chartSourceOf(props.code)!;
const state = chartNumbers.follow(source.line);
const title = chartHeadOf(props.code)?.title ?? null;

// ----------[ Computed ]----------

const drawn = computed(() => {
    const { numbers } = state;

    return numbers?.status === "ready" && numbers.table ? `${source.headText}\n${numbers.table}` : null;
});

const why = computed(() => {
    if (state.failed) return translate("core.frontend.reading.chart.live.failed");

    const status = state.numbers?.status;

    return status && status !== "ready" ? translate(`core.frontend.reading.chart.live.${status}`) : null;
});

const updated = computed(() => {
    const since = state.numbers?.since;

    return since ? translate("core.frontend.reading.chart.live.updated", { when: dateTime(since) }) : null;
});

// ----------[ Methods ]----------

function again(): void {
    chartNumbers.askAgain([source.line]);
}
</script>

<template>
    <div class="min-w-0" data-live-chart>
        <template v-if="drawn">
            <ChartCard :code="drawn" />
            <p class="m-0 flex flex-wrap items-center gap-x-2 pt-1 text-small text-text-3" data-chart-since>
                <span>{{ updated }}</span>
                <template v-if="state.numbers?.isPartial">
                    <span>{{ translate("core.frontend.reading.chart.live.partial") }}</span>
                </template>
                <template v-if="state.numbers?.href">
                    <Link :href="state.numbers.href" class="text-text-2 underline">
                        {{ translate("core.frontend.reading.chart.live.open") }}
                    </Link>
                </template>
            </p>
        </template>
        <template v-else-if="why">
            <figure
                class="m-0 w-full rounded-[10px] border border-border-2 bg-bg-2 px-3 py-2 text-[12px] leading-4.5"
                data-chart-unavailable
            >
                <h4 class="m-0 pb-1 text-[13px] font-medium text-text">{{ title }}</h4>
                <p class="m-0 flex items-center gap-2 text-text-2">
                    {{ why }}
                    <template v-if="state.failed">
                        <GhostButton size="small" @click="again">
                            {{ translate("core.frontend.reading.chart.live.again") }}
                        </GhostButton>
                    </template>
                </p>
            </figure>
        </template>
        <template v-else>
            <ChartCard :code="source.headText" is-writing />
        </template>
    </div>
</template>
