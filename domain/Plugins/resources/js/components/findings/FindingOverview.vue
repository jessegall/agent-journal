<script setup lang="ts">
import { computed } from "vue";
import type { FindingOverviewData, PluginRunPageData } from "@generated/types/plugins";
import { translate } from "@shared/translate";
import { findingsHref, overviewHref, type FindingRun } from "../../composables/findingLinks";
import FindingBars from "./FindingBars.vue";
import FindingLocations from "./FindingLocations.vue";
import FindingMissed from "./FindingMissed.vue";

/**
 * What a check found, counted: by rule, each of which opens its findings, beside by folder, each of which narrows the
 * page, and the new ones. A few findings stand under it one by one.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    run: PluginRunPageData;
    findings: FindingOverviewData;
    isLast: boolean;
}>();

const RULES_SHOWN = 12;
const FOLDERS_SHOWN = 9;

// ----------[ Computed ]----------

const shownRun = computed<FindingRun>(() => ({ pluginId: props.run.pluginId, runId: props.findings.runId }));
const filter = computed(() => props.findings.filter);
const hasChanges = computed(() => !props.isLast && props.findings.totals.new !== null);
const unchecked = computed(() => (props.isLast ? [] : props.run.missedFolders));

const coverage = computed(() => {
    const report = props.isLast ? null : props.run.coverage;

    return report !== null && report.missedFiles + report.skipped.length > 0 ? report : null;
});

// ----------[ Methods ]----------

function ruleHref(rule: string): string {
    return findingsHref(shownRun.value, { ...filter.value, rules: [rule] });
}

function folderHref(folder: string): string {
    return overviewHref({ ...shownRun.value, runId: props.run.runId }, { ...filter.value, folder });
}

function findingHref(id: string): string {
    return findingsHref(shownRun.value, filter.value, { at: id });
}
</script>

<template>
    <div class="grid flex-1 border-t border-line sm:grid-cols-[1.62fr_1fr]" data-finding-overview>
        <div class="flex min-w-0 flex-col gap-6 pt-3.5 pb-6 sm:pt-4">
            <FindingBars
                :title="translate('plugins.frontend.findings.rules')"
                :groups="findings.byRule"
                :total="findings.listed"
                :limit="RULES_SHOWN"
                :href-of="ruleHref"
                :has-changes="hasChanges"
                class="[&>header]:max-sm:hidden"
            />
            <template v-if="findings.all.length > 0">
                <FindingLocations
                    :title="translate('plugins.frontend.findings.findings')"
                    :count="findings.listed"
                    :locations="findings.all"
                    :href-of="findingHref"
                    wide
                />
            </template>
        </div>
        <div class="flex min-w-0 flex-col gap-6 border-line pb-6 max-sm:border-t max-sm:pt-4 sm:border-l sm:pt-4">
            <FindingBars
                :title="translate('plugins.frontend.findings.folders')"
                :groups="findings.byFolder"
                :total="findings.listed"
                :limit="FOLDERS_SHOWN"
                :href-of="folderHref"
                :unchecked="unchecked"
                is-code
            />
            <template v-if="hasChanges && findings.newest.length > 0">
                <FindingLocations
                    :title="translate('plugins.frontend.findings.new')"
                    :count="findings.totals.new ?? 0"
                    :locations="findings.newest"
                    :href-of="findingHref"
                    :all-href="findingsHref(shownRun, { ...filter, isNew: true })"
                />
            </template>
            <template v-if="coverage"><FindingMissed :coverage="coverage" /></template>
        </div>
    </div>
</template>
