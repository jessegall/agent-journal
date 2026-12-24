<script setup lang="ts">
import PrimaryButton from "@components/button/PrimaryButton.vue";
import SecondaryButton from "@components/button/SecondaryButton.vue";
import Icon from "@components/icon/Icon.vue";
import { translate } from "@shared/translate";

/**
 * What can be done with the findings of a rule: go to the first one, and give them all to an agent.
 */

// ----------[ Setup ]----------

defineProps<{
    firstHref: string | null;
    canGive: boolean;
}>();

const emit = defineEmits<{
    give: [];
}>();
</script>

<template>
    <div class="flex gap-2 max-sm:[&>*]:min-h-11 max-sm:[&>*]:flex-1">
        <template v-if="firstHref">
            <PrimaryButton :href="firstHref" size="large" data-finding-first>
                {{ translate("plugins.frontend.findings.first_finding") }}
                <span class="ml-1 max-sm:hidden" aria-hidden="true">
                    <kbd class="rounded-control border border-current px-1.5 py-px text-[11px] opacity-60">
                        {{ translate("plugins.frontend.findings.enter") }}
                    </kbd>
                </span>
            </PrimaryButton>
        </template>
        <template v-if="canGive">
            <SecondaryButton size="large" data-finding-rule-give @click="emit('give')">
                <Icon name="agents" :size="13" />
                {{ translate("plugins.frontend.findings.give") }}
            </SecondaryButton>
        </template>
    </div>
</template>
