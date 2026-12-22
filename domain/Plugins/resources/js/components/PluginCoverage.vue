<script setup lang="ts">
import { computed } from "vue";
import FoldedSection from "@components/display/FoldedSection.vue";
import Icon from "@components/icon/Icon.vue";
import type { PluginCoverageData } from "@generated/types/plugins";
import { translate } from "@shared/translate";
import PluginSection from "./PluginSection.vue";

/**
 * The rules a check looked at, and, shut until asked for, those that do not count for the project with why.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    coverage: PluginCoverageData;
}>();

// ----------[ Computed ]----------

const leftOutTitle = computed(() =>
    translate("plugins.frontend.plugin_coverage.left_out", { count: props.coverage.leftOut.length }),
);
</script>

<template>
    <template v-if="coverage.checked.length > 0">
        <PluginSection :title="translate('plugins.frontend.plugin_coverage.title')" :count="coverage.checked.length">
            <ul class="grid gap-x-6 @min-[560px]:grid-cols-2">
                <li
                    v-for="rule in coverage.checked"
                    :key="rule"
                    class="flex min-h-8 items-center gap-2 text-field text-text-2"
                >
                    <Icon name="tick" :size="13" class="flex-none text-text-3" />
                    <span class="min-w-0 wrap-anywhere">{{ rule }}</span>
                </li>
            </ul>
        </PluginSection>
    </template>
    <template v-if="coverage.leftOut.length > 0">
        <FoldedSection :title="leftOutTitle" class="@max-[699px]:[&>button]:px-4" data-plugin-left-out>
            <ul class="divide-y divide-line px-4 pb-4 @min-[700px]:px-6">
                <li
                    v-for="(row, position) in coverage.leftOut"
                    :key="position"
                    class="flex min-h-8 flex-wrap items-center gap-x-3 py-1 text-small"
                >
                    <span class="min-w-32 flex-1 wrap-anywhere text-text-2">{{ row.rule }}</span>
                    <span class="text-text-3">{{ row.reason }}</span>
                </li>
            </ul>
        </FoldedSection>
    </template>
</template>
