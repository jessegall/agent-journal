<script setup lang="ts">
import { translate } from "@shared/translate";
import type { IntegrationOverviewData } from "@generated/types/integrations";
import OverviewLine from "./OverviewLine.vue";
import OverviewSection from "./OverviewSection.vue";

/**
 * What a described integration offers, each with what it needs before an agent uses it.
 */

// ----------[ Setup ]----------

defineProps<{
    overview: IntegrationOverviewData;
}>();
</script>

<template>
    <OverviewSection
        :title="translate('integrations.frontend.overview.actions')"
        :count="overview.actions.length"
        data-integration-actions
    >
        <template v-for="action in overview.actions" :key="action.key">
            <OverviewLine :name="action.label">
                <p class="m-0 truncate font-mono text-small text-text-3">{{ action.request }}</p>
                <template #end>
                    <span class="flex-none text-small text-text-3">{{ action.permission }}</span>
                </template>
            </OverviewLine>
        </template>
    </OverviewSection>
</template>
