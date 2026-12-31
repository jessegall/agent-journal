<script setup lang="ts">
import type { FindingRuleData } from "@generated/types/plugins";
import FindingSkill from "./FindingSkill.vue";

/**
 * What a rule means, with the skill that teaches it, under the code on a phone.
 */

// ----------[ Setup ]----------

defineProps<{
    rule: FindingRuleData;
}>();
</script>

<template>
    <template v-if="rule.meaning">
        <p class="m-0 mt-1.5 text-body leading-[1.45] text-text-2">{{ rule.meaning }}</p>
    </template>
    <template v-if="rule.skill"><FindingSkill :name="rule.skill" class="mt-2" /></template>
</template>
