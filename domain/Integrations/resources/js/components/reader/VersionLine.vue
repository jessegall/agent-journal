<script setup lang="ts">
import PageActionButton from "@components/button/PageActionButton.vue";
import { dayTime } from "@shared/format";
import { useNow } from "@shared/useNow";
import type { IntegrationVersionLineData } from "@generated/types/integrations";
import OverviewLine from "./OverviewLine.vue";

/**
 * A version in the history of an integration: what changed, who made it and when, with Undo on the newest.
 */

// ----------[ Setup ]----------

defineProps<{
    version: IntegrationVersionLineData;
}>();

// ----------[ Composables ]----------

const now = useNow();
</script>

<template>
    <OverviewLine :name="version.title" data-integration-version>
        <p class="m-0 text-small text-text-3">{{ version.change }}</p>
        <p class="m-0 text-small text-text-3">{{ version.people }} · {{ dayTime(version.at, now) }}</p>
        <template v-if="version.undo" #end>
            <PageActionButton :action="version.undo" size="touch" data-version-undo />
        </template>
    </OverviewLine>
</template>
