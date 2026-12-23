<script setup lang="ts">
import ChildCardButton from "@components/layout/ChildCardButton.vue";
import type { ChildCardBadgeData, ChildCardData } from "@/generated/types/core";
import { useChildCards } from "@shared/useChildCards";

/**
 * The buttons of the floating cards of a page, for the right end of its bar. The domains register the cards; one with
 * nothing to show yet has no button, unless it was opened by its address. What the cards hold
 * is missing until the first one opens.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    cards: ChildCardData[];
    badges: Record<string, ChildCardBadgeData>;
    contents?: Record<string, Record<string, unknown> | undefined>;
    pageHref: string;
}>();

// ----------[ Composables ]----------

const { openKey } = useChildCards(
    () => props.cards,
    () => props.pageHref,
);

// ----------[ Methods ]----------

function isShown(card: ChildCardData): boolean {
    return openKey.value === card.key || props.badges[card.key]?.isHidden !== true;
}

function setOpen(card: ChildCardData, isOpen: boolean): void {
    if (isOpen) openKey.value = card.key;
    else if (openKey.value === card.key) openKey.value = null;
}
</script>

<template>
    <template v-for="card in cards" :key="card.key">
        <template v-if="isShown(card)">
            <ChildCardButton
                :card="card"
                :badge="badges[card.key]"
                :content="contents?.[card.key]"
                :open="openKey === card.key"
                @update:open="setOpen(card, $event)"
            />
        </template>
    </template>
</template>
