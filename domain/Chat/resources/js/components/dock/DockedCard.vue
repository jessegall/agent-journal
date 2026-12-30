<script setup lang="ts">
import { computed, ref, watch } from "vue";
import PageActionIconButton from "@components/button/PageActionIconButton.vue";
import ItemMenuButton from "@components/list/ItemMenuButton.vue";
import { isAsked } from "@shared/askedActions";
import { provideMenuCapability } from "@shared/menuActions";
import { useMenuTarget } from "@shared/useContextMenu";
import type { DockItemData } from "@generated/types/chat";
import CollapsibleRecordCard from "../display/CollapsibleRecordCard.vue";
import { useDockCardOpen } from "../../composables/useDockFolds";
import { useFloatingDockItems } from "../../composables/useFloatingDockItems";
import { dockedCard } from "../../menuActions";
import { waitsForViewer } from "./dockCards";

/**
 * A card docked above the message box, collapsed until the viewer opens it, with its menu, Close and a pin while it is
 * kept there; someone who only reads along has neither. On a phone it closes from its menu. It folds once its record no
 * longer waits for the viewer, and one that starts folded is folded each time it is shown.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    item: DockItemData;
    startsFolded?: boolean;
}>();

const emit = defineEmits<{
    opened: [];
}>();

const IS_OPEN = props.startsFolded ? ref(false) : useDockCardOpen(() => props.item.key);

// ----------[ Composables ]----------

const { undock } = useFloatingDockItems();

const cardTarget = useMenuTarget(() => ({
    key: "chat.dock-card",
    subject: props.item.key,
    capabilities: [provideMenuCapability(dockedCard, { showInWindow: () => undock(props.item.key) })],
}));

// ----------[ Computed ]----------

const isPinned = computed(() => props.item.isPinned !== isAsked(props.item.pin));

// ----------[ Watchers ]----------

watch(
    () => waitsForViewer(props.item),
    (isWaiting) => {
        if (!isWaiting) IS_OPEN.value = false;
    },
);

watch(IS_OPEN, tellOpened);

// ----------[ Methods ]----------

function tellOpened(isOpened: boolean): void {
    if (isOpened) emit("opened");
}
</script>

<template>
    <div :data-context-menu="cardTarget.mark" data-dock-card-frame>
        <CollapsibleRecordCard v-model:open="IS_OPEN" :card="item.card" :data-dock-key="item.key" data-docked-card>
            <template #controls>
                <template v-if="isPinned && item.pin">
                    <PageActionIconButton
                        class="text-text! @max-[480px]:size-10"
                        :action="item.pin"
                        icon="pin"
                        data-dock-pin
                    />
                </template>
                <ItemMenuButton
                    class="@max-[480px]:size-10"
                    :mark="cardTarget.mark"
                    :subject="item.card.title"
                    square
                    data-dock-card-menu
                />
                <template v-if="item.close">
                    <PageActionIconButton
                        class="@max-[480px]:hidden"
                        :action="item.close"
                        icon="close"
                        data-dock-close
                    />
                </template>
            </template>
        </CollapsibleRecordCard>
    </div>
</template>
