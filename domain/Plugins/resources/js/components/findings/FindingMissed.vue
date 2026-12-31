<script setup lang="ts">
import { computed } from "vue";
import Icon from "@components/icon/Icon.vue";
import type { PluginCoverageData } from "@generated/types/plugins";
import { translate } from "@shared/translate";
import { numberText } from "../../composables/findingNumbers";

/**
 * What a check could not look at, each with why: the files together by their reason, then the rules.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    coverage: PluginCoverageData;
}>();

// ----------[ Computed ]----------

const lines = computed(() => [
    ...props.coverage.skippedFiles.map((missed) => ({
        key: `files:${missed.reason}`,
        title: translate("plugins.frontend.findings.files_count", {
            count: missed.count,
            files: numberText(missed.count),
        }),
        icon: "file" as const,
        reason: missed.reason,
        names: missed.files.join("\n"),
    })),
    ...props.coverage.skipped.map((skipped) => ({
        key: `rule:${skipped.rule}:${skipped.file}:${skipped.reason}`,
        title: [skipped.rule, skipped.file].filter(Boolean).join(" · "),
        icon: "lines" as const,
        reason: skipped.reason,
        names: undefined,
    })),
]);
</script>

<template>
    <section :aria-label="translate('plugins.frontend.findings.not_checked')" data-finding-missed>
        <header class="flex h-7 items-center px-4 sm:px-6">
            <h2 class="text-[13.5px] font-semibold text-text">
                {{ translate("plugins.frontend.findings.not_checked") }}
            </h2>
        </header>
        <ul class="m-0 list-none p-0">
            <template v-for="line in lines" :key="line.key">
                <li class="flex h-11 items-center gap-3 px-4 sm:px-6">
                    <Icon :name="line.icon" :size="15" class="flex-none text-tone-warn" />
                    <span class="min-w-0 flex-1">
                        <span class="block truncate text-body text-text" :title="line.names ?? line.title">
                            {{ line.title }}
                        </span>
                        <span class="block truncate text-small text-text-3">{{ line.reason }}</span>
                    </span>
                </li>
            </template>
        </ul>
    </section>
</template>
