<script setup lang="ts">
import IconButton from "@components/button/IconButton.vue";
import CardPlaceButtons from "@components/layout/CardPlaceButtons.vue";
import ChildCardContent from "@components/layout/ChildCardContent.vue";
import FloatingWindow from "@components/layout/FloatingWindow.vue";
import ViewPopover from "@components/menu/ViewPopover.vue";
import type { CardPlace, ChildCardData } from "@/generated/types/core";
import { providePanelViewOptions } from "@shared/panelViewOptions";
import { translate } from "@shared/translate";
import { useCardWindows } from "@shared/useCardWindows";

/**
 * A floating card as a window: it stays open while the viewer works beside it, and is dragged and resized as any window.
 */

// ----------[ Setup ]----------

defineProps<{
    card: ChildCardData;
    content?: Record<string, unknown>;
}>();

const emit = defineEmits<{
    close: [];
    move: [place: CardPlace];
}>();

const CLOSE_LABEL = translate("core.frontend.dialog.header.close");
const RESIZE_LABEL = translate("core.frontend.layout.card_place.resize");
const VIEW_OPTIONS = providePanelViewOptions();

// ----------[ Composables ]----------

const { positionOf, move } = useCardWindows();
</script>

<template>
    <FloatingWindow
        :title="card.label"
        :resize-label="RESIZE_LABEL"
        :position="positionOf(card.key)"
        data-child-card-window
        @update:position="move(card.key, $event)"
    >
        <template #controls>
            <template v-if="VIEW_OPTIONS.length > 0"><ViewPopover :options="VIEW_OPTIONS" /></template>
            <CardPlaceButtons :card="card" @move="emit('move', $event)" />
            <IconButton icon="close" :label="CLOSE_LABEL" data-child-card-close @click="emit('close')" />
        </template>
        <div class="relative flex h-full flex-col" data-child-card-content>
            <ChildCardContent :card="card" :content="content" is-open />
        </div>
    </FloatingWindow>
</template>
