<script setup lang="ts">
import { computed } from "vue";
import SecondaryButton from "@components/button/SecondaryButton.vue";
import type { CheckProgressData, FindingTotalsData, PluginRunPageData } from "@generated/types/plugins";
import { translate } from "@shared/translate";
import { numberText } from "../../composables/findingNumbers";
import FindingMark from "./FindingMark.vue";
import FindingNumber from "./FindingNumber.vue";
import FindingState from "./FindingState.vue";
import FindingStateNumbers from "./FindingStateNumbers.vue";

/**
 * Why a check came to no result or only looked at a part, with what it found in that part.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    run: PluginRunPageData;
    time: string;
    totals: FindingTotalsData | null;
}>();

// ----------[ Computed ]----------

const line = computed(() => [props.run.outcome.reason, props.time].filter(Boolean).join(" · "));

const title = computed(() =>
    props.totals === null ? props.run.outcome.label : translate("plugins.frontend.findings.not_finished"),
);

// ----------[ Methods ]----------

function ofText({ checked, total }: CheckProgressData): string {
    return translate("plugins.frontend.findings.of", { checked: numberText(checked), total: numberText(total) });
}
</script>

<template>
    <FindingState :title="title" :line="line" is-warning>
        <template #mark><FindingMark state="warn" /></template>
        <template v-if="run.actions.checkoutHref">
            <SecondaryButton size="touch" :href="run.actions.checkoutHref">
                {{ translate("plugins.frontend.run.change_checkout") }}
            </SecondaryButton>
        </template>
        <template v-if="totals">
            <FindingStateNumbers>
                <FindingNumber
                    :value="numberText(totals.findings)"
                    :label="translate('plugins.frontend.findings.findings')"
                />
                <FindingNumber
                    :value="numberText(totals.files)"
                    :label="translate('plugins.frontend.findings.files')"
                />
                <FindingNumber :value="ofText(run.rules)" :label="translate('plugins.frontend.findings.rules')" />
                <FindingNumber
                    :value="ofText(run.files)"
                    :label="translate('plugins.frontend.findings.files_checked')"
                />
            </FindingStateNumbers>
        </template>
    </FindingState>
</template>
