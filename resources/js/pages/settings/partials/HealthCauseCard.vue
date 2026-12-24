<script setup lang="ts">
import SecondaryButton from "@components/button/SecondaryButton.vue";
import FactItem from "@components/list/FactItem.vue";
import FactList from "@components/list/FactList.vue";
import GroupLabel from "@components/list/GroupLabel.vue";
import { translate } from "@shared/translate";
import type { HealthCauseData } from "@/generated/types/core";

/**
 * What an alert most likely comes from: how much of it, what is known of it, and the way to act on it.
 */

// ----------[ Setup ]----------

defineProps<{
    cause: HealthCauseData;
}>();
</script>

<template>
    <section>
        <GroupLabel class="mb-1.75 font-medium">
            {{ translate("core.frontend.pages.settings.health.likely_cause") }}
        </GroupLabel>
        <article class="rounded-[10px] border border-border-2 bg-bg p-3" data-health-cause>
            <h3 class="flex items-center gap-2 text-body font-semibold text-text">
                <span class="min-w-0 flex-1 truncate">{{ cause.name }}</span>
                <span class="font-medium tabular-nums">{{ cause.value }}</span>
            </h3>
            <template v-if="cause.facts.length > 0">
                <FactList compact class="mt-2.25">
                    <template v-for="fact in cause.facts" :key="fact.label">
                        <FactItem :term="fact.label">{{ fact.value }}</FactItem>
                    </template>
                </FactList>
            </template>
            <template v-if="cause.href">
                <SecondaryButton class="mt-3" size="touch" :href="cause.href" data-health-cause-show>
                    {{ translate("core.frontend.shell.health.show") }}
                </SecondaryButton>
            </template>
        </article>
    </section>
</template>
