<script setup lang="ts">
import { onMounted, ref, useTemplateRef, watch } from "vue";
import CardPlaceButtons from "@components/layout/CardPlaceButtons.vue";
import ChildCardBarButton from "@components/layout/ChildCardBarButton.vue";
import ChildCardContent from "@components/layout/ChildCardContent.vue";
import Popover from "@components/menu/Popover.vue";
import ViewPopover from "@components/menu/ViewPopover.vue";
import PanelHeader from "@components/panel/PanelHeader.vue";
import type { CardPlace, ChildCardBadgeData, ChildCardData } from "@/generated/types/core";
import { providePanelViewOptions } from "@shared/panelViewOptions";

/**
 * A button in the bar of a page that opens a floating card over it. The card hangs under the right end of the bar, or comes
 * up from the bottom of a phone, and its buttons move it to a window or a tab.
 */

// ----------[ Setup ]----------

defineProps<{
    card: ChildCardData;
    badge?: ChildCardBadgeData;
    content?: Record<string, unknown>;
}>();

const emit = defineEmits<{
    move: [place: CardPlace];
}>();

const isOpen = defineModel<boolean>("open", { required: true });

const CARD_WIDTH = 400;
const EDGE = 8;
const VIEW_OPTIONS = providePanelViewOptions();

// ----------[ State ]----------

const anchor = useTemplateRef<HTMLElement>("anchor");
const corner = ref<{ x: number; y: number }>();

// ----------[ Watchers ]----------

watch(isOpen, findCorner, { flush: "sync" });

// ----------[ Lifecycle ]----------

onMounted(findCorner);

// ----------[ Methods ]----------

function findCorner(): void {
    const bar = anchor.value?.closest("header")?.getBoundingClientRect();

    if (bar) corner.value = { x: bar.right - EDGE, y: bar.bottom };
}
</script>

<template>
    <span ref="anchor" class="flex flex-none" :data-child-card="card.key">
        <Popover
            v-model:open="isOpen"
            :label="card.label"
            :point="corner"
            align="right"
            :width="CARD_WIDTH"
            sheet-on-phone
        >
            <template #trigger>
                <ChildCardBarButton :card="card" :badge="badge" :is-open="isOpen" @click="isOpen = !isOpen" />
            </template>
            <div class="relative flex max-h-[min(532px,80dvh)] flex-col" data-child-card-content>
                <PanelHeader :title="card.label" @close="isOpen = false">
                    <CardPlaceButtons :card="card" @move="emit('move', $event)" />
                    <template v-if="VIEW_OPTIONS.length > 0" #menu>
                        <ViewPopover :options="VIEW_OPTIONS" />
                    </template>
                </PanelHeader>
                <ChildCardContent :card="card" :content="content" :is-open="isOpen" />
            </div>
        </Popover>
    </span>
</template>
