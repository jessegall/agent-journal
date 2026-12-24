<script setup lang="ts">
import { computed } from "vue";
import type { PluginRunPageData } from "@generated/types/plugins";
import { translate } from "@shared/translate";
import { numberText } from "../../composables/findingNumbers";
import FindingMark from "./FindingMark.vue";
import FindingNumber from "./FindingNumber.vue";
import FindingState from "./FindingState.vue";
import FindingStateNumbers from "./FindingStateNumbers.vue";

/**
 * That a check found nothing, with what it looked at and how many findings are gone since the one before.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    run: PluginRunPageData;
    time: string;
    gone: number | null;
}>();

// ----------[ Computed ]----------

const line = computed(() => {
    const files = props.run.files.checked;

    return [
        props.time,
        translate("plugins.frontend.findings.files_count", { count: files, files: numberText(files) }),
        translate("plugins.frontend.findings.rules_count", { count: props.run.rules.checked }),
    ].join(" · ");
});
</script>

<template>
    <FindingState :title="translate('plugins.frontend.findings.no_findings')" :line="line">
        <template #mark><FindingMark state="good" /></template>
        <template v-if="gone !== null">
            <FindingStateNumbers>
                <FindingNumber value="0" :label="translate('plugins.frontend.findings.new')" />
                <FindingNumber
                    :value="numberText(gone)"
                    :label="translate('plugins.frontend.findings.gone')"
                    tone="gone"
                />
            </FindingStateNumbers>
        </template>
    </FindingState>
</template>
