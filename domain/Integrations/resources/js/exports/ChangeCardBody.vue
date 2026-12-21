<script setup lang="ts">
import ChangeDecision from "../components/ChangeDecision.vue";
import type { IntegrationChangeCardData } from "@generated/types/integrations";

/**
 * What stands under the title of a prepared change on its card: what is sent, to decide in place.
 */

// ----------[ Setup ]----------

defineProps<{
    card: IntegrationChangeCardData;
}>();
</script>

<template>
    <ChangeDecision class="px-3 pb-3" :decision="card.decision" />
</template>
