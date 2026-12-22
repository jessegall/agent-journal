<script setup lang="ts">
import { computed } from "vue";
import type { PluginFindingFileData } from "@generated/types/plugins";
import { translate } from "@shared/translate";
import PluginFindingLine from "./PluginFindingLine.vue";
import PluginSection from "./PluginSection.vue";

/**
 * What a check found, by file: the line, the rule and the text of the checker, all as plain text.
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
                <PluginFindingLine v-for="(finding, position) in file.findings" :key="position" :finding="finding" />
            </ul>
        </template>
        <template v-if="count === 0">
            <p class="m-0 text-small text-text-3">{{ emptyText }}</p>
        </template>
    </PluginSection>
</template>
