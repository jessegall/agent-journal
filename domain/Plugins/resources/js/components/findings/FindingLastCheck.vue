<script setup lang="ts">
import type { FindingOverviewData } from "@generated/types/plugins";
import { dayTime } from "@shared/format";
import { translate } from "@shared/translate";
import { useNow } from "@shared/useNow";
import { numberText } from "../../composables/findingNumbers";

/**
 * Which check the findings under it are of, while a later one goes on or came to no result.
 */

// ----------[ Setup ]----------

defineProps<{
    findings: FindingOverviewData;
}>();

// ----------[ Composables ]----------

const now = useNow();
</script>

<template>
    <p
        class="m-0 flex flex-none flex-wrap items-baseline gap-x-2.5 border-t border-line px-4 pt-3 pb-3 text-body tabular-nums sm:px-6"
        data-finding-last-check
    >
        <span class="font-medium text-text">{{ translate("plugins.frontend.findings.last_check") }}</span>
        <template v-if="findings.endedAt">
            <span class="text-text-3">{{ dayTime(findings.endedAt, now) }}</span>
        </template>
        <span class="text-text">
            {{
                translate("plugins.frontend.findings.findings_count", {
                    count: findings.totals.findings,
                    findings: numberText(findings.totals.findings),
                })
            }}
        </span>
    </p>
</template>
