<script setup lang="ts">
import { Link, router } from "@inertiajs/vue3";
import { nextTick, ref } from "vue";
import PageActionButton from "@components/button/PageActionButton.vue";
import PrimaryButton from "@components/button/PrimaryButton.vue";
import SecondaryButton from "@components/button/SecondaryButton.vue";
import EmptyState from "@components/feedback/EmptyState.vue";
import LiveChartCard from "@components/reading/LiveChartCard.vue";
import { index, show } from "@generated/routes/metrics";
import { dateTime } from "@shared/format";
import { translate } from "@shared/translate";
import type { MetricData, MetricNumberData, MetricNumbersData } from "@/generated/types/metrics";

/**
 * One metric: its chart and its numbers, newest first. A number is corrected where it stands, and says what it read
 * before and who changed it.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    metric: MetricData;
    line: string;
    chart: string | null;
    numbers: MetricNumbersData;
}>();

// ----------[ State ]----------

const editing = ref<string | null>(null);
const typed = ref("");
const failed = ref<string | null>(null);
const isSaving = ref(false);
const field = ref<HTMLInputElement[]>([]);

// ----------[ Methods ]----------

async function edit(number: MetricNumberData): Promise<void> {
    editing.value = number.id;
    typed.value = number.value;
    failed.value = null;

    await nextTick();
    field.value[0]?.select();
}

function cancel(): void {
    editing.value = null;
    failed.value = null;
}

function save(number: MetricNumberData): void {
    if (typed.value.trim() === number.value) return cancel();

    isSaving.value = true;
    router.post(
        number.correctHref,
        { value: typed.value.trim() },
        {
            preserveState: true,
            preserveScroll: true,
            onSuccess: cancel,
            onError: () => (failed.value = number.id),
            onFinish: () => (isSaving.value = false),
        },
    );
}
</script>

<template>
    <article class="@container/metric flex min-w-0 flex-col gap-4 overflow-y-auto p-4" scroll-region data-metric>
        <Link :href="index().url" class="text-small text-text-3 @2xl/page:hidden">
            ‹ {{ translate("metrics.frontend.record.back") }}
        </Link>

        <header class="flex flex-wrap items-start justify-between gap-2">
            <div class="min-w-0">
                <h1 class="m-0 text-[17px] font-medium break-words text-text">{{ metric.name }}</h1>
                <p class="m-0 text-small text-text-3">{{ line }}</p>
            </div>
            <PageActionButton :action="metric.delete" is-outlined />
        </header>

        <template v-if="chart">
            <LiveChartCard :key="chart" :code="chart" />
        </template>

        <section :aria-label="translate('metrics.frontend.record.numbers')">
            <template v-if="numbers.rows.length === 0">
                <EmptyState :title="translate('metrics.frontend.record.empty')" />
            </template>
            <ul class="m-0 list-none divide-y divide-border-2 p-0">
                <li v-for="number in numbers.rows" :key="number.id" class="py-2" data-metric-number>
                    <div class="flex flex-wrap items-baseline gap-x-3 gap-y-1">
                        <template v-if="editing === number.id">
                            <form class="flex flex-wrap items-center gap-2" @submit.prevent="save(number)">
                                <input
                                    ref="field"
                                    v-model="typed"
                                    type="text"
                                    inputmode="decimal"
                                    class="w-36 rounded-control border border-border-3 bg-bg-2 px-2 py-1 text-field text-text tabular-nums outline-none"
                                    :aria-label="translate('metrics.frontend.record.value')"
                                    @keydown.esc.prevent="cancel"
                                />
                                <PrimaryButton size="small" type="submit" :pending="isSaving">
                                    {{ translate("metrics.frontend.record.save") }}
                                </PrimaryButton>
                                <SecondaryButton size="small" type="button" @click="cancel">
                                    {{ translate("metrics.frontend.record.cancel") }}
                                </SecondaryButton>
                            </form>
                        </template>
                        <template v-else>
                            <button
                                type="button"
                                class="min-w-24 cursor-text rounded-control px-1 text-left text-[15px] font-medium text-text tabular-nums hover:bg-hover"
                                :aria-label="translate('metrics.frontend.record.correct', { value: number.value })"
                                @click="edit(number)"
                            >
                                {{ number.value }}
                            </button>
                        </template>
                        <span class="min-w-0 flex-1 text-small text-text-2">{{ number.labels }}</span>
                        <span class="text-small text-text-3">{{ dateTime(number.at) }} · {{ number.by }}</span>
                        <PageActionButton :action="number.delete" is-ghost />
                    </div>
                    <p v-if="failed === number.id" class="m-0 pt-1 text-small text-danger" role="alert">
                        {{ translate("metrics.frontend.record.not_saved") }}
                    </p>
                    <p v-for="change in number.changes" :key="change.changedAt" class="m-0 pl-1 text-small text-text-3">
                        {{
                            translate("metrics.frontend.record.was", {
                                value: change.was,
                                by: change.by,
                                when: dateTime(change.changedAt),
                            })
                        }}
                    </p>
                </li>
            </ul>
            <nav v-if="numbers.pages > 1" class="flex items-center gap-3 pt-3 text-small text-text-3">
                <Link
                    v-if="numbers.page > 1"
                    :href="show(metric.id, { query: { numbers: numbers.page - 1 } }).url"
                    preserve-scroll
                >
                    {{ translate("metrics.frontend.record.newer") }}
                </Link>
                <span>
                    {{ translate("metrics.frontend.record.page", { page: numbers.page, pages: numbers.pages }) }}
                </span>
                <Link
                    v-if="numbers.page < numbers.pages"
                    :href="show(metric.id, { query: { numbers: numbers.page + 1 } }).url"
                    preserve-scroll
                >
                    {{ translate("metrics.frontend.record.older") }}
                </Link>
            </nav>
        </section>
    </article>
</template>
