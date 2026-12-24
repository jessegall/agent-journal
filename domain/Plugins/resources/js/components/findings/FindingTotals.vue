<script setup lang="ts">
import type { CheckProgressData, FindingTotalsData } from "@generated/types/plugins";
import { translate } from "@shared/translate";
import { numberText } from "../../composables/findingNumbers";
import FindingNumber from "./FindingNumber.vue";

/**
 * What a check found in all, with what is new and gone since the check before it, and when it was and what it looked at.
 */

// ----------[ Setup ]----------

defineProps<{
    totals: FindingTotalsData;
    time: string;
    rules: CheckProgressData;
    files: CheckProgressData;
}>();
</script>

<template>
    <div
        class="flex flex-none flex-wrap items-end gap-x-4 gap-y-3.5 px-4 pt-5 pb-3.5 sm:gap-x-9 sm:px-6 sm:pt-6 sm:pb-5"
        data-finding-totals
    >
        <p class="m-0 flex items-baseline gap-2.5 max-sm:w-full">
            <b class="text-[44px] leading-none font-semibold tracking-[-.02em] text-text tabular-nums">
                {{ numberText(totals.findings) }}
            </b>
            <span class="text-base text-text-2">{{ translate("plugins.frontend.findings.findings") }}</span>
        </p>
        <span aria-hidden="true" class="h-9 w-px bg-line max-sm:hidden" />
        <FindingNumber :value="numberText(totals.files)" :label="translate('plugins.frontend.findings.files')" />
        <FindingNumber :value="numberText(totals.rules)" :label="translate('plugins.frontend.findings.rules')" />
        <template v-if="totals.new !== null && totals.gone !== null">
            <span aria-hidden="true" class="h-9 w-px bg-line" />
            <FindingNumber
                :value="numberText(totals.new)"
                :label="translate('plugins.frontend.findings.new')"
                tone="new"
            />
            <FindingNumber
                :value="numberText(totals.gone)"
                :label="translate('plugins.frontend.findings.gone')"
                tone="gone"
            />
        </template>
        <p class="m-0 ml-auto text-right text-small leading-[1.6] text-text-3 tabular-nums max-sm:hidden">
            {{ time }}
            <br />
            {{
                translate("plugins.frontend.findings.looked_at", {
                    checked: rules.checked,
                    rules: rules.total,
                    files: translate("plugins.frontend.findings.files_count", {
                        count: files.checked,
                        files: numberText(files.checked),
                    }),
                })
            }}
        </p>
    </div>
</template>
