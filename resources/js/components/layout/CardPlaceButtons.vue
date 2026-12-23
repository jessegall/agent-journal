<script setup lang="ts">
import { computed } from "vue";
import GhostButton from "@components/button/GhostButton.vue";
import IconButton from "@components/button/IconButton.vue";
import type { IconName } from "@components/icon/Icon.vue";
import type { CardPlace, ChildCardData } from "@/generated/types/core";
import { translate } from "@shared/translate";
import { PHONE_BAR, useMediaMatch } from "@shared/useMediaMatch";

/**
 * The buttons of a floating card that move it to another place: a window, a tab, or back under its button. A phone has no
 * room for a window. In the tabs the way out is written in words, as there an icon alone reads as one more tab.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    card: ChildCardData;
}>();

const emit = defineEmits<{
    move: [place: CardPlace];
}>();

const ICONS: Record<CardPlace, IconName> = { button: "chevron-down", window: "pop-out", tabs: "sidebar-expand" };

const LABELS: Record<CardPlace, string> = {
    button: translate("core.frontend.layout.card_place.dock"),
    window: translate("core.frontend.layout.card_place.undock"),
    tabs: translate("core.frontend.layout.card_place.move_to_tabs"),
};

const PLACES: CardPlace[] = ["window", "tabs", "button"];

// ----------[ Composables ]----------

const isPhone = useMediaMatch(PHONE_BAR);

// ----------[ Computed ]----------

const shownPlace = computed(() => (isPhone.value && props.card.place === "window" ? "button" : props.card.place));

const offered = computed(() =>
    PLACES.filter((place) => place !== shownPlace.value && !(isPhone.value && place === "window")),
);

/** The place Undock leads to: a window, and on a phone back under its button. */
const wayOut = computed<CardPlace>(() => (isPhone.value ? "button" : "window"));

// ----------[ Methods ]----------

function labelOf(place: CardPlace): string {
    return props.card.place === "tabs" && place === "button"
        ? translate("core.frontend.layout.card_place.move_to_card")
        : LABELS[place];
}
</script>

<template>
    <template v-if="card.placeHref">
        <template v-for="place in offered" :key="place">
            <template v-if="shownPlace === 'tabs' && place === wayOut">
                <GhostButton size="small" class="flex-none" :data-card-move="place" @click="emit('move', place)">
                    {{ LABELS.window }}
                </GhostButton>
            </template>
            <template v-else>
                <IconButton
                    :icon="ICONS[place]"
                    :label="labelOf(place)"
                    :data-card-move="place"
                    @click="emit('move', place)"
                />
            </template>
        </template>
    </template>
</template>
