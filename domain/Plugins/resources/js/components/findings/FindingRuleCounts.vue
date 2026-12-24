<script setup lang="ts">
import { computed } from "vue";
import type { FindingRuleData } from "@generated/types/plugins";
import { translate } from "@shared/translate";
import { numberText, shareText } from "../../composables/findingNumbers";

/**
 * The numbers of a rule under its name: its findings and files, its part of all findings, and what is new and gone.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    rule: FindingRuleData;
    total: number;
}>();

// ----------[ Computed ]----------

const counts = computed(() => [
    {
        count: numberText(props.rule.count),
        word: translate("plugins.frontend.findings.findings_word", { count: props.rule.count }),
    },
    {
        count: numberText(props.rule.files),
        word: translate("plugins.frontend.findings.files_word", { count: props.rule.files }),
    },
]);
</script>

<template>
    <p class="m-0 flex flex-wrap gap-x-4.5 text-body text-text-3 tabular-nums">
        <template v-for="{ count, word } in counts" :key="word">
            <span>
                <b class="font-medium text-text">{{ count }}</b>
                {{ word }}
            </span>
        </template>
        <span class="font-medium text-text max-sm:hidden">{{ shareText(rule.count, total) }}</span>
        <template v-if="rule.new">
            <span class="text-tone-warn">
                {{ translate("plugins.frontend.findings.new_count", { count: numberText(rule.new) }) }}
            </span>
        </template>
        <template v-if="rule.gone">
            <span class="text-tone-good max-sm:hidden">
                {{ translate("plugins.frontend.findings.gone_count", { count: numberText(rule.gone) }) }}
            </span>
        </template>
    </p>
</template>
