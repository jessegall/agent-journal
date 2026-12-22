<script setup lang="ts">
import Icon from "@components/icon/Icon.vue";
import type { PluginSkippedRuleData } from "@generated/types/plugins";
import { translate } from "@shared/translate";
import PluginSection from "./PluginSection.vue";

/**
 * The rules and files a check could not look at, each with why.
 */

// ----------[ Setup ]----------

defineProps<{
    rows: readonly PluginSkippedRuleData[];
}>();
</script>

<template>
    <PluginSection :title="translate('plugins.frontend.plugin_missed.title')" :count="rows.length">
        <ul class="divide-y divide-line">
            <li
                v-for="(row, position) in rows"
                :key="position"
                class="flex min-h-12 flex-wrap items-center gap-x-2.5 gap-y-0.5 py-1.5 text-field"
                data-plugin-missed
            >
                <Icon name="alert" :size="15" class="flex-none text-tone-warn" />
                <span class="min-w-40 flex-1 wrap-anywhere">
                    <template v-if="row.rule">
                        <span class="block text-text">{{ row.rule }}</span>
                    </template>
                    <template v-if="row.file">
                        <code class="block text-small text-text-3">{{ row.file }}</code>
                    </template>
                </span>
                <span class="text-small wrap-anywhere text-text-2">{{ row.reason }}</span>
            </li>
        </ul>
    </PluginSection>
</template>
