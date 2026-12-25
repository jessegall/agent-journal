<script setup lang="ts">
import type { RepositoryRequestCardData } from "@generated/types/integrations";
import RepositoryDecision from "../components/RepositoryDecision.vue";

/**
 * What stands under the title of refused repositories on their card.
 */

// ----------[ Setup ]----------

defineProps<{
    card: RepositoryRequestCardData;
}>();
</script>

<template>
    <template v-if="card.decision.repositories.length > 0">
        <div class="px-3 pt-0.5 pb-3" data-repository-request-body>
            <RepositoryDecision :decision="card.decision" />
        </div>
    </template>
</template>
