<script setup lang="ts">
import { computed } from "vue";
import Icon from "@components/icon/Icon.vue";
import TypeCase from "@components/tabs/TypeCase.vue";
import RichText from "@components/text/RichText.vue";
import type { ProjectDashboardData } from "@generated/types/plugins";
import { translate } from "@shared/translate";
import DashboardBars from "./DashboardBars.vue";
import DashboardButton from "./DashboardButton.vue";
import DashboardCode from "./DashboardCode.vue";
import DashboardFacts from "./DashboardFacts.vue";
import DashboardFile from "./DashboardFile.vue";
import DashboardList from "./DashboardList.vue";
import DashboardNumber from "./DashboardNumber.vue";
import DashboardPart from "./DashboardPart.vue";
import DashboardProgress from "./DashboardProgress.vue";
import DashboardTable from "./DashboardTable.vue";
import DashboardTrend from "./DashboardTrend.vue";

/**
 * The blocks of a page in their order, or beside each other where there is room. A block may hold others.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    blocks: ProjectDashboardData["blocks"];
    isBeside?: boolean;
}>();

const NUMBERS_LOOK = [
    "grid gap-y-4.5 @max-xl:grid-cols-2 @xl:grid-flow-col @xl:auto-cols-fr",
    "[&>*]:border-l [&>*]:border-line [&>*]:px-4 @xl:[&>*]:px-6",
    "[&>*:first-child]:border-l-0 [&>*:first-child]:pl-0",
    "@max-xl:[&>*:nth-child(odd)]:border-l-0 @max-xl:[&>*:nth-child(odd)]:pl-0",
];

// ----------[ Computed ]----------

const order = computed(() => {
    if (!props.isBeside) return "below";

    return props.blocks.every(({ type }) => type === "number") ? "numbers" : "beside";
});
</script>

<template>
    <div
        :class="
            {
                numbers: NUMBERS_LOOK,
                beside: 'grid gap-x-10 gap-y-6 @xl:grid-cols-[repeat(auto-fit,minmax(min(100%,180px),1fr))]',
                below: 'flex min-w-0 flex-col gap-8',
            }[order]
        "
        data-dashboard-blocks
    >
        <template v-for="(block, index) in blocks" :key="index">
            <TypeCase :item="block">
                <template #row="{ item }"><DashboardBlocks :blocks="item.blocks" is-beside /></template>
                <template #card="{ item }">
                    <div class="min-w-0 rounded-card border border-border bg-surface p-4" data-dashboard-card>
                        <DashboardPart :title="item.title"><DashboardBlocks :blocks="item.blocks" /></DashboardPart>
                    </div>
                </template>
                <template #heading="{ item }">
                    <h2 class="m-0 text-body font-semibold text-text" data-dashboard-heading>{{ item.text }}</h2>
                </template>
                <template #text="{ item }">
                    <RichText class="max-w-180 min-w-0 text-body text-text" :html="item.html" />
                </template>
                <template #number="{ item }"><DashboardNumber :block="item" /></template>
                <template #bars="{ item }"><DashboardBars :block="item" /></template>
                <template #progress="{ item }"><DashboardProgress :block="item" /></template>
                <template #table="{ item }"><DashboardTable :block="item" /></template>
                <template #list="{ item }"><DashboardList :block="item" /></template>
                <template #facts="{ item }"><DashboardFacts :block="item" /></template>
                <template #code="{ item }"><DashboardCode :block="item" /></template>
                <template #file="{ item }"><DashboardFile :block="item" /></template>
                <template #trend="{ item }"><DashboardTrend :block="item" /></template>
                <template #button="{ item }">
                    <div class="flex min-w-0 flex-wrap gap-2"><DashboardButton :key="item.key" :block="item" /></div>
                </template>
                <template #unsupported>
                    <p
                        class="m-0 flex h-9 items-center gap-2 rounded-card border border-dashed border-border-2 px-3.5 text-body text-text-3"
                        data-dashboard-unsupported
                    >
                        <Icon name="help" :size="14" />
                        {{ translate("plugins.frontend.dashboard.not_supported") }}
                    </p>
                </template>
            </TypeCase>
        </template>
    </div>
</template>
