<script setup lang="ts">
import ChildCardBarButton from "@components/layout/ChildCardBarButton.vue";
import ChildCardButton from "@components/layout/ChildCardButton.vue";
import ChildCardWindow from "@components/layout/ChildCardWindow.vue";
import SwitchCase from "@components/tabs/SwitchCase.vue";
import type { CardPlace, ChildCardBadgeData, ChildCardData } from "@/generated/types/core";
import { moveCard } from "@shared/useCardPlace";
import { useChildCards } from "@shared/useChildCards";
import { router } from "@inertiajs/vue3";

/**
 * The buttons of the floating cards of a page, for the right end of its bar, each opening its card where the viewer wants
 * it: under the button, as a window or as a tab of the panel beside the page. The domains register the cards; one with
 * nothing to show yet has no button, and one in the menu only while it needs the viewer, unless it is open. What the
 * cards hold is missing until the first one opens.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    cards: ChildCardData[];
    badges: Record<string, ChildCardBadgeData>;
    contents?: Record<string, Record<string, unknown> | undefined>;
    pageHref: string;
    openTab?: string;
}>();

// ----------[ Composables ]----------

const { isOpen, setOpen, opensAt } = useChildCards(
    () => props.cards,
    () => props.pageHref,
);

// ----------[ Methods ]----------

function isShown(card: ChildCardData): boolean {
    const badge = props.badges[card.key];

    if (isOpen(card) || props.openTab === card.key) return true;

    return card.isInMenu ? badge?.needsViewer === true : badge?.isHidden !== true;
}

function toggleTab(card: ChildCardData): void {
    router.visit(props.openTab === card.key ? props.pageHref : card.href);
}

function move(card: ChildCardData, place: CardPlace): void {
    setOpen(card, false);
    moveCard(card, place, () => place !== "tabs" && setOpen({ ...card, place }, true));
}
</script>

<template>
    <template v-for="card in cards" :key="card.key">
        <template v-if="isShown(card)">
            <SwitchCase :value="opensAt(card)">
                <template #button>
                    <ChildCardButton
                        :card="card"
                        :badge="badges[card.key]"
                        :content="contents?.[card.key]"
                        :open="isOpen(card)"
                        @update:open="setOpen(card, $event)"
                        @move="move(card, $event)"
                    />
                </template>
                <template #window>
                    <span class="flex flex-none" :data-child-card="card.key">
                        <ChildCardBarButton
                            :card="card"
                            :badge="badges[card.key]"
                            :is-open="isOpen(card)"
                            @click="setOpen(card, !isOpen(card))"
                        />
                        <template v-if="isOpen(card)">
                            <ChildCardWindow
                                :card="card"
                                :content="contents?.[card.key]"
                                @close="setOpen(card, false)"
                                @move="move(card, $event)"
                            />
                        </template>
                    </span>
                </template>
                <template #default>
                    <span class="flex flex-none" :data-child-card="card.key">
                        <ChildCardBarButton
                            :card="card"
                            :badge="badges[card.key]"
                            :is-open="openTab === card.key"
                            @click="toggleTab(card)"
                        />
                    </span>
                </template>
            </SwitchCase>
        </template>
    </template>
</template>
