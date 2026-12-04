<script setup lang="ts">
import type { DockCardEnvelope } from "@shared/dockCards";
import DockPart from "../../../components/dock/DockPart.vue";
import { bodyParts, isFlush } from "../../../recordPanel";

/**
 * The parts a record's owner composed under its card's header, one under another, such as a long run's output or a
 * sequence's steps: a terminal reaches the card's edges, every other part keeps its padding.
 */
defineProps<{ card: DockCardEnvelope }>();

const PADDED = "px-3 py-1.5 first:pt-2.5 last:pb-2.5";
</script>

<template>
    <template v-for="part in bodyParts(card)" :key="part.key">
        <div :class="isFlush(part) ? '' : PADDED" :data-flush="isFlush(part) || undefined">
            <DockPart :node="part" :path="`${card.placementId}/${part.key}`" />
        </div>
    </template>
</template>
