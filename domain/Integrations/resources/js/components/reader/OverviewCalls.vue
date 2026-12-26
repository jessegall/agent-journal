<script setup lang="ts">
import GhostButton from "@components/button/GhostButton.vue";
import { translate } from "@shared/translate";
import type { IntegrationOverviewData } from "@generated/types/integrations";
import CallLine from "./CallLine.vue";
import OverviewSection from "./OverviewSection.vue";

/**
 * The last calls of a described integration, with the way to all of them.
 */

// ----------[ Setup ]----------

defineProps<{
    overview: IntegrationOverviewData;
}>();
</script>

<template>
    <OverviewSection
        :title="translate('integrations.frontend.overview.calls')"
        :count="overview.callCount"
    >
        <template #aside>
            <GhostButton size="small" :href="overview.callsHref" class="-mr-2.5" data-all-calls>
                {{ translate("integrations.frontend.overview.all_calls") }}
            </GhostButton>
        </template>
        <template v-for="call in overview.calls" :key="call.id">
            <CallLine :call="call" />
        </template>
    </OverviewSection>
</template>
