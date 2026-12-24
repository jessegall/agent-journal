<script setup lang="ts">
import { computed } from "vue";
import { router } from "@inertiajs/vue3";
import Toggle from "@components/form/Toggle.vue";
import ListPager from "@components/list/ListPager.vue";
import type { PluginFindingsData } from "@generated/types/plugins";
import { translate } from "@shared/translate";
import PluginFindingCounts from "./PluginFindingCounts.vue";
import PluginFindingLine from "./PluginFindingLine.vue";
import PluginSection from "./PluginSection.vue";

/**
 * What a check found: how many findings each rule and folder has, which narrow the list, and under them one page of the
 * findings by file, all as plain text.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    findings: PluginFindingsData;
    emptyText: string;
}>();

const ONLY = ["findings"];

// ----------[ Computed ]----------

const isEmpty = computed(() => props.findings.total === 0);
const hasChanged = computed(() => props.findings.changed.count > 0 || props.findings.changed.isChosen);

// ----------[ Methods ]----------

function flipChanged(): void {
    router.get(
        props.findings.changed.href,
        {},
        { only: ONLY, preserveState: true, preserveScroll: true, replace: true },
    );
}
</script>

<template>
    <PluginSection
        :title="translate('plugins.frontend.plugin_findings.title')"
        :count="isEmpty ? undefined : findings.total"
    >
        <template v-if="hasChanged" #aside>
            <span class="flex items-center gap-2 text-small text-text-2" data-plugin-changed>
                <span aria-hidden="true">{{ findings.changed.label }}</span>
                <span class="text-text-3 tabular-nums">{{ findings.changed.count }}</span>
                <Toggle
                    :label="findings.changed.label"
                    :model-value="findings.changed.isChosen"
                    @update:model-value="flipChanged"
                />
            </span>
        </template>
        <template v-if="isEmpty">
            <p class="m-0 text-small text-text-3">{{ emptyText }}</p>
        </template>
        <template v-else>
            <div class="grid gap-x-6 gap-y-3 pt-1 pb-2 @min-[560px]:grid-cols-2">
                <PluginFindingCounts
                    :title="translate('plugins.frontend.plugin_findings.rules')"
                    :counts="findings.rules"
                    :only="ONLY"
                />
                <PluginFindingCounts
                    :title="translate('plugins.frontend.plugin_findings.folders')"
                    :counts="findings.folders"
                    :only="ONLY"
                />
            </div>
            <template v-for="file in findings.files" :key="file.path">
                <h4 class="mt-1.5 mb-0 flex min-h-8.5 items-center font-mono text-small font-normal text-text-2">
                    <span class="min-w-0 flex-1 wrap-anywhere">{{ file.path }}</span>
                </h4>
                <ul>
                    <PluginFindingLine
                        v-for="(finding, position) in file.findings"
                        :key="position"
                        :finding="finding"
                    />
                </ul>
            </template>
            <template v-if="findings.listed === 0">
                <p class="m-0 text-small text-text-3">{{ translate("plugins.frontend.plugin_findings.no_match") }}</p>
            </template>
            <ListPager v-bind="findings.pager" :only="ONLY" preserve-state class="-mx-4 mt-2 @min-[700px]:-mx-6" />
        </template>
    </PluginSection>
</template>
