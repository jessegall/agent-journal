<script setup lang="ts">
import StateBadge from "@components/feedback/StateBadge.vue";
import Icon from "@components/icon/Icon.vue";
import type { PluginRunLineData } from "@generated/types/plugins";
import { dayTime } from "@shared/format";
import { translate } from "@shared/translate";
import { useNow } from "@shared/useNow";
import { Link } from "@inertiajs/vue3";
import PluginSection from "./PluginSection.vue";

/**
 * The last checks of a project, each with when it started and by whom, which open their page.
 */

// ----------[ Setup ]----------

defineProps<{
    runs: readonly PluginRunLineData[];
}>();

// ----------[ Composables ]----------

const now = useNow();
</script>

<template>
    <PluginSection :title="translate('plugins.frontend.plugin_last_checks.title')">
        <ul class="divide-y divide-line">
            <template v-for="run in runs" :key="run.id">
                <li>
                    <Link
                        :href="run.href"
                        class="flex min-h-11.5 items-center gap-3 py-1.5 outline-none focus-visible:outline-2 focus-visible:outline-focus"
                        data-plugin-run-line
                    >
                        <span class="min-w-0 flex-1">
                            <StateBadge v-bind="run.state" />
                            <span class="block truncate text-small text-text-3">
                                {{ dayTime(run.at, now) }} · {{ run.by }} · {{ run.reach }}
                            </span>
                        </span>
                        <Icon name="chevron" :size="14" class="flex-none text-text-4" />
                    </Link>
                </li>
            </template>
        </ul>
        <template v-if="runs.length === 0">
            <p class="m-0 text-small text-text-3">{{ translate("plugins.frontend.plugin_last_checks.none") }}</p>
        </template>
    </PluginSection>
</template>
