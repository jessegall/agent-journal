<script setup lang="ts">
import type { FindingRuleData } from "@generated/types/plugins";
import { translate } from "@shared/translate";
import FindingSkill from "./FindingSkill.vue";

/**
 * What a rule means and how to repair it, with the skill that teaches it, beside the code.
 */

// ----------[ Setup ]----------

defineProps<{
    rule: FindingRuleData;
}>();
</script>

<template>
    <template v-if="rule.meaning">
        <h3 class="mt-4.5 mb-1 text-small font-normal text-text-3">
            {{ translate("plugins.frontend.findings.meaning") }}
        </h3>
        <p class="m-0">{{ rule.meaning }}</p>
    </template>
    <template v-if="rule.repair">
        <h3 class="mt-4.5 mb-1 text-small font-normal text-text-3">
            {{ translate("plugins.frontend.findings.repair_title") }}
        </h3>
        <p class="m-0">{{ rule.repair }}</p>
    </template>
    <template v-if="rule.skill"><FindingSkill :name="rule.skill" class="mt-2.5" /></template>
</template>
