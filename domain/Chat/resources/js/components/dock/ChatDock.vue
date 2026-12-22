<script setup lang="ts">
import { computed, ref, useTemplateRef, watch } from "vue";
import FoldRegion from "@components/layout/FoldRegion.vue";
import { isAsked } from "@shared/askedActions";
import type { ChatDockData, DockItemData } from "@generated/types/chat";
import { useDockFolds } from "../../composables/useDockFolds";
import { useFloatingDockItems } from "../../composables/useFloatingDockItems";
import DockedCard from "./DockedCard.vue";
import DockFold from "./DockFold.vue";
import DockFoldList from "./DockFoldList.vue";
import DockTopLine from "./DockTopLine.vue";
import FinishedCardsLine from "./FinishedCardsLine.vue";
import { haveMoved, moveFocusFrom, revealCard, waitsForViewer } from "./dockCards";

/**
 * The cards docked above a chat's message box in one frame, the newest nearest it. Several cards have a line on top that
 * folds the dock to itself; it stays so until a card it was folded without arrives. A new card arrives open and is
 * scrolled to, and cards that are done share one line. A card that has a place in the chat is folded here, stays apart from
 * that line, and comes and goes without moving the others slowly. It is mounted anew for another chat.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    dock: ChatDockData;
}>();

const emit = defineEmits<{
    emptied: [];
}>();

// ----------[ State ]----------

const list = useTemplateRef<HTMLElement>("list");
const isMove = ref(false);

// ----------[ Composables ]----------

const folds = useDockFolds();
const { isFloating } = useFloatingDockItems();

// ----------[ Computed ]----------

const openItems = computed(() => props.dock.items.filter((item) => !isClosing(item)));
const itemKeys = computed(() => openItems.value.map((item) => item.key));
const dockedItems = computed(() => openItems.value.filter((item) => !isFloating(item.key)));
const waitingCount = computed(() => dockedItems.value.filter(waitsForViewer).length);
const finishedItems = computed(() => dockedItems.value.filter(joinsFinished));
const hasFinishedLine = computed(() => finishedItems.value.length > 1);
const shownItems = computed(() =>
    hasFinishedLine.value ? dockedItems.value.filter((item) => !joinsFinished(item)) : dockedItems.value,
);
const hasTopLine = computed(() => dockedItems.value.length > 1);
const isOpen = computed(() => !hasTopLine.value || !folds.isDockCollapsed(props.dock.chatKey, itemKeys.value));

// ----------[ Watchers ]----------

watch(dockedItems, noteMove);

// ----------[ Methods ]----------

function isClosing(item: DockItemData): boolean {
    return isAsked(item.close) || (item.isFinished && isAsked(props.dock.closeFinished));
}

function joinsFinished(item: DockItemData): boolean {
    return item.isFinished && !item.place;
}

function noteMove(now: DockItemData[], before: DockItemData[]): void {
    isMove.value = haveMoved(now, before);
}

function toggle(): void {
    if (isOpen.value) return folds.collapseDock(props.dock.chatKey, itemKeys.value);

    folds.openDock(props.dock.chatKey);
}

function reveal(card: Element | null | undefined): void {
    if (card && list.value) void revealCard(card, list.value);
}

function revealOpened(key: string): void {
    reveal(list.value?.querySelector(`[data-dock-key="${key}"]`));
}

async function passFocusOn(leaving: Element): Promise<void> {
    const isTaken = await moveFocusFrom(leaving, list.value);

    if (!isTaken) emit("emptied");
}
</script>

<template>
    <DockFold class="-mb-1.5" :is-shown="dockedItems.length > 0" :is-move="isMove" @leaving="passFocusOn">
        <section :aria-label="dock.label" data-chat-dock>
            <div class="@container mb-1.5 overflow-clip rounded-[10px] border border-line bg-bg-2">
                <DockFold :is-shown="hasTopLine" :is-move="isMove">
                    <div>
                        <DockTopLine
                            :class="isOpen && 'border-b border-line'"
                            :count="dockedItems.length"
                            :waiting-count="waitingCount"
                            :is-open="isOpen"
                            @toggle="toggle"
                        />
                    </div>
                </DockFold>
                <FoldRegion :is-open="isOpen">
                    <div ref="list" class="max-h-[50vh] overflow-x-hidden overflow-y-auto" data-dock-list>
                        <DockFold :is-shown="hasFinishedLine" @leaving="passFocusOn">
                            <FinishedCardsLine
                                :class="shownItems.length > 0 && 'border-b border-line'"
                                :items="finishedItems"
                                :close-all="dock.closeFinished"
                                @opened="revealOpened"
                                @leaving="passFocusOn"
                            />
                        </DockFold>
                        <DockFoldList :items="shownItems" :is-move="isMove" @arrived="reveal" @leaving="passFocusOn">
                            <template #default="{ item }">
                                <DockedCard
                                    :item="item"
                                    :starts-folded="Boolean(item.place)"
                                    @opened="revealOpened(item.key)"
                                />
                            </template>
                        </DockFoldList>
                    </div>
                </FoldRegion>
            </div>
        </section>
    </DockFold>
</template>
