<script setup lang="ts">
import { computed } from "vue";
import type { PluginCoverageData } from "@generated/types/plugins";
import { translate } from "@shared/translate";
import PluginMissedLine from "./PluginMissedLine.vue";
import PluginSection from "./PluginSection.vue";

/**
 * What a check could not look at, each with why: the files together by their reason, then the rules.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    coverage: PluginCoverageData;
}>();

// ----------[ Computed ]----------

const count = computed(() => props.coverage.missedFiles + props.coverage.skipped.length);
</script>

<template>
    <PluginSection :title="translate('plugins.frontend.plugin_missed.title')" :count="count">
        <ul class="divide-y divide-line">
            <PluginMissedLine
                v-for="(missed, position) in coverage.skippedFiles"
                :key="`files-${position}`"
                :title="translate('plugins.frontend.plugin_missed.files', { count: missed.count })"
                :files="missed.files"
                :count="missed.count"
                :reason="missed.reason"
            />
            <PluginMissedLine
                v-for="(row, position) in coverage.skipped"
                :key="`rule-${position}`"
                :title="row.rule"
                :files="row.file ? [row.file] : []"
                :reason="row.reason"
            />
        </ul>
    </PluginSection>
</template>
