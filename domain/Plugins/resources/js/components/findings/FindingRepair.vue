<script setup lang="ts">
import type { FindingRuleData } from "@generated/types/plugins";
import { translate } from "@shared/translate";
import FindingExample from "./FindingExample.vue";
import FindingSkill from "./FindingSkill.vue";

/**
 * How a finding of a rule is repaired: in words, with the skill that teaches it, and as code before and after.
 */

// ----------[ Setup ]----------

defineProps<{
    rule: FindingRuleData;
    fileName: string;
}>();
</script>

<template>
    <section class="flex flex-col gap-3">
        <h2 class="m-0 text-[14px] font-semibold text-text">
            {{ translate("plugins.frontend.findings.repair_title") }}
        </h2>
        <template v-if="rule.repair">
            <p class="m-0 max-w-[64ch] text-[14px] leading-[1.6] text-text-2">{{ rule.repair }}</p>
        </template>
        <template v-if="rule.skill"><FindingSkill :name="rule.skill" /></template>
        <div class="grid gap-3 md:grid-cols-2">
            <template v-if="rule.wrong">
                <FindingExample
                    :title="translate('plugins.frontend.findings.wrong')"
                    :code="rule.wrong"
                    :file-name="fileName"
                />
            </template>
            <template v-if="rule.right">
                <FindingExample
                    :title="translate('plugins.frontend.findings.right')"
                    :code="rule.right"
                    :file-name="fileName"
                    is-right
                />
            </template>
        </div>
    </section>
</template>
