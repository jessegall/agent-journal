<script setup lang="ts">
import type { PluginFindingData } from "@generated/types/plugins";

/**
 * One finding of a check: the line, the rule and the text of the checker, all as plain text.
 */

// ----------[ Setup ]----------

defineProps<{
    finding: PluginFindingData;
}>();
</script>

<template>
    <li class="flex min-h-9.5 items-baseline gap-3 py-2 text-field @min-[700px]:pl-3.5" data-plugin-finding>
        <code class="w-9.5 flex-none text-right text-small text-text-3">{{ finding.line || "" }}</code>
        <span class="min-w-0 flex-1 wrap-anywhere">
            <span class="block text-text">{{ finding.rule }}</span>
            <template v-if="finding.text">
                <span class="block text-small text-text-3">{{ finding.text }}</span>
            </template>
        </span>
    </li>
</template>
