<script setup lang="ts">
import { translate } from "@shared/translate";
import type { IntegrationOverviewData } from "@generated/types/integrations";
import OverviewSection from "./OverviewSection.vue";
import VersionLine from "./VersionLine.vue";

/**
 * The versions of a described integration, the newest first, with Undo.
 */

// ----------[ Setup ]----------

defineProps<{
    overview: IntegrationOverviewData;
}>();
</script>

<template>
    <OverviewSection
        :title="translate('integrations.frontend.overview.history')"
        :count="overview.versionCount"
    >
        <template v-for="version in overview.versions" :key="version.number">
            <VersionLine :version="version" />
        </template>
    </OverviewSection>
</template>
