<script setup lang="ts">
import { computed } from "vue";
import type { PluginCoverageData } from "@generated/types/plugins";
import { translate } from "@shared/translate";
import { coverageParts } from "../composables/coverageParts";

/**
 * How many of the rules that count for the project were checked, as a bar and in numbers.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    coverage: PluginCoverageData;
}>();

// ----------[ Computed ]----------

const checked = computed(() => props.coverage.checked.length);
const parts = computed(() => coverageParts(checked.value, props.coverage.missed));

const words = computed(() =>
    translate("plugins.frontend.plugin_coverage_bar.rules", {
        checked: checked.value,
        total: checked.value + props.coverage.missed,
    }),
);
</script>

<template>
    <template v-if="parts.length > 0">
        <div
            class="flex items-center gap-3 px-4 pb-5 text-small whitespace-nowrap text-text-3 @min-[700px]:pr-6 @min-[700px]:pl-20.5"
            data-plugin-coverage-bar
        >
            <span class="flex h-1.5 min-w-0 flex-1 gap-0.75 @min-[700px]:max-w-60" aria-hidden="true">
                <span
                    v-for="(isChecked, position) in parts"
                    :key="position"
                    class="flex-1 rounded-xs"
                    :class="isChecked ? 'bg-text-3' : 'border border-tone-warn'"
                />
            </span>
            {{ words }}
        </div>
    </template>
</template>
