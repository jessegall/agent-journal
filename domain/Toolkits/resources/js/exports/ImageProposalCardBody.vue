<script setup lang="ts">
import type { ImageProposalCardData } from "@generated/types/toolkits";
import ProposedTool from "../components/proposal/ProposedTool.vue";

/**
 * What stands on the card of a proposed tool under its name.
 */

// ----------[ Setup ]----------

defineProps<{
    card: ImageProposalCardData;
}>();
</script>

<template>
    <ProposedTool :proposal="card.proposal" />
</template>
