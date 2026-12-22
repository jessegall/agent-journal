<script setup lang="ts">
import { computed } from "vue";
import type { PluginFindingFileData } from "@generated/types/plugins";
import { translate } from "@shared/translate";
import PluginSection from "./PluginSection.vue";

/**
 * What a check found, by file: the line, the rule and what the checker said of it, all as plain text.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    files: readonly PluginFindingFileData[];
    emptyText: string;
}>();

// ----------[ Computed ]----------

const count = computed(() => props.files.reduce((sum, file) => sum + file.findings.length, 0));
</script>

<template>
    <PluginSection
        :title="translate('plugins.frontend.plugin_findings.title')"
        :count="count === 0 ? undefined : count"
    >
        <template v-for="file in files" :key="file.path">
            <h4 class="mt-1.5 mb-0 flex min-h-8.5 items-center gap-2 font-mono text-small font-normal text-text-2">
                <span class="min-w-0 flex-1 wrap-anywhere">{{ file.path }}</span>
                <span class="font-sans text-text-3 tabular-nums">{{ file.findings.length }}</span>
            </h4>
            <ul>
                <li
                    v-for="(finding, position) in file.findings"
                    :key="position"
                    class="flex min-h-9.5 items-baseline gap-3 py-2 text-field @min-[700px]:pl-3.5"
                    data-plugin-finding
                >
                    <code class="w-9.5 flex-none text-right text-small text-text-3">{{ finding.line || "" }}</code>
                    <span class="min-w-0 flex-1 wrap-anywhere">
                        <span class="block text-text">{{ finding.rule }}</span>
                        <template v-if="finding.text">
                            <span class="block text-small text-text-3">{{ finding.text }}</span>
                        </template>
                    </span>
                </li>
            </ul>
        </template>
        <template v-if="count === 0">
            <p class="m-0 text-small text-text-3">{{ emptyText }}</p>
        </template>
    </PluginSection>
</template>
