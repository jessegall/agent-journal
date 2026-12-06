<script setup lang="ts">
import type { DockCardEnvelope } from "@generated/types/chat";
import DockElement from "../../../components/dock/DockElement.vue";
import { bodyElements, isFlush } from "../../../recordPanel";

/**
 * The elements a record's owner composed under its card's header, one under another, such as a long run's output or a
 * sequence's steps: a terminal reaches the card's edges, every other element keeps its padding.
 */
defineProps<{ card: DockCardEnvelope }>();

const PADDED = "px-3 py-1.5 first:pt-2.5 last:pb-2.5";
</script>

<template>
    <template v-for="element in bodyElements(card)" :key="element.key">
        <div :class="isFlush(element) ? '' : PADDED" :data-flush="isFlush(element) || undefined">
            <DockElement :node="element" :path="`${card.entryId}/${element.key}`" />
        </div>
    </template>
</template>
