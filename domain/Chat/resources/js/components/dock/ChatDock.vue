<script setup lang="ts">
import { router } from "@inertiajs/vue3";
import { computed, nextTick, ref, useTemplateRef, watch } from "vue";
import SecondaryButton from "@components/button/SecondaryButton.vue";
import FoldRegion from "@components/layout/FoldRegion.vue";
import { isTakenOff } from "@shared/askedActions";
import { translate } from "@shared/translate";
import type { ChatDockData, DockItemData } from "@generated/types/chat";
import { openDockCard, useHostDockFolds } from "../../composables/useDockFolds";
import { useFloatingDockItems } from "../../composables/useFloatingDockItems";
import { useConversationHost } from "../../conversationHost";
import DockedCard from "./DockedCard.vue";
import DockFold from "./DockFold.vue";
import DockFoldList from "./DockFoldList.vue";
import DockTopLine from "./DockTopLine.vue";
import FinishedCardsLine from "./FinishedCardsLine.vue";
import { moveFocusFrom, revealCard, waitsForViewer } from "./dockCards";

/**
 * The cards docked above a chat's message box in one frame, the newest nearest it, with a line on top of several that
 * folds them into that line; a card that comes then stands open above it until it is folded too. Cards that are done
 * share one line; one that has a place in the chat is folded and stays apart from that line. In a window over a page it
 * starts folded and stays so. It is mounted anew for another chat.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    dock: ChatDockData;
    overflow?: DockItemData[];
}>();

const emit = defineEmits<{
    emptied: [];
}>();

// ----------[ State ]----------

const list = useTemplateRef<HTMLElement>("list");
const frame = useTemplateRef<HTMLElement>("frame");
const fresh = useTemplateRef<HTMLElement>("fresh");
const isOverflowOpen = ref(false);
const frontFinishedKey = ref<string>();

// ----------[ Composables ]----------

const { nameOf, isWindow } = useConversationHost();
const folds = useHostDockFolds(isWindow);
const { isFloating } = useFloatingDockItems();

// ----------[ Computed ]----------

const openItems = computed(() => props.dock.items.filter((item) => !isClosing(item)));
const itemKeys = computed(() => openItems.value.map((item) => item.key));
const dockedItems = computed(() => openItems.value.filter((item) => !isFloating(item.key)));
const rowItems = computed(() => dockedItems.value.filter((item) => folds.isInRow(props.dock.chatKey, item)));
const hasTopLine = computed(() => dockedItems.value.length > 1);
const isOpen = computed(() => !hasTopLine.value || rowItems.value.length === 0);
const listedItems = computed(() => (isOpen.value ? dockedItems.value : rowItems.value));
const freshItems = computed(() => dockedItems.value.filter((item) => !listedItems.value.includes(item)));
const waitingCount = computed(() => listedItems.value.filter(waitsForViewer).length);
const finishedItems = computed(() => listedItems.value.filter(joinsFinished));
const hasFinishedLine = computed(() => finishedItems.value.length > 1);

const olderItems = computed(() => {
    if (!isOverflowOpen.value || props.dock.overflowCount === 0) return [];

    return (props.overflow ?? []).filter(
        ({ key, close }) => !itemKeys.value.includes(key) && !isFloating(key) && !isTakenOff(close),
    );
});

const shownItems = computed(() => {
    const visible = hasFinishedLine.value
        ? listedItems.value.filter((item) => !joinsFinished(item))
        : listedItems.value;

    return [...olderItems.value, ...visible];
});

// ----------[ Watchers ]----------

watch(dockedItems, (items, previous) => {
    const newest = items.at(-1);
    const previousNewest = previous.at(-1);

    if (!newest) return;

    if (previousNewest && newest.shownAt <= previousNewest.shownAt) return;

    frontFinishedKey.value = newest.isFinished ? newest.key : undefined;

    if (!isWindow) void nextTick(() => revealOpened(newest.key));
});

watch(
    () =>
        openItems.value
            .filter((item) => !waitsForViewer(item))
            .map((item) => item.key)
            .join(),
    () => folds.forgetAnswered(props.dock.chatKey, openItems.value),
    { immediate: true },
);

// ----------[ Methods ]----------

function isClosing(item: DockItemData): boolean {
    return isTakenOff(item.close);
}

function joinsFinished(item: DockItemData): boolean {
    return item.isFinished && !item.place && item.key !== frontFinishedKey.value && !waitsForViewer(item);
}

function toggle(): void {
    if (isOpen.value) return folds.foldDock(props.dock.chatKey, openItems.value);

    freshItems.value.forEach((item) => openDockCard(item.key));
    folds.openDock(props.dock.chatKey);
}

function toggleOverflow(): void {
    isOverflowOpen.value = !isOverflowOpen.value;

    if (isOverflowOpen.value && props.overflow === undefined) {
        router.reload({ only: [nameOf("dockOverflow")], preserveErrors: true });
    }
}

function reveal(card: Element | null | undefined, within = list.value): void {
    if (card && within) void revealCard(card, within);
}

function revealFresh(card: Element): void {
    reveal(card, fresh.value);
}

function passFreshFocusOn(leaving: Element): void {
    void passFocusOn(leaving, frame.value);
}

function revealOpened(key: string): void {
    reveal(list.value?.querySelector(`[data-dock-key="${key}"]`));
}

async function passFocusOn(leaving: Element, within = list.value): Promise<void> {
    const isTaken = await moveFocusFrom(leaving, within);

    if (!isTaken) emit("emptied");
}
</script>

<template>
    <DockFold class="-mb-1.5" :is-shown="dockedItems.length > 0" @leaving="passFocusOn">
        <section :aria-label="dock.label" data-chat-dock>
            <div ref="frame" class="@container mb-1.5 overflow-clip rounded-[10px] border border-line bg-bg-2">
                <DockFold :is-shown="freshItems.length > 0" @leaving="passFreshFocusOn">
                    <div
                        ref="fresh"
                        class="max-h-[50vh] has-[[data-tall-card]]:max-h-[60vh] overflow-x-hidden overflow-y-auto border-b border-line"
                        data-dock-fresh
                    >
                        <DockFoldList :items="freshItems" @arrived="revealFresh" @leaving="passFreshFocusOn">
                            <template #default="{ item }">
                                <DockedCard :item="item" stands-alone @folded="folds.foldCard(dock.chatKey, item)" />
                            </template>
                        </DockFoldList>
                    </div>
                </DockFold>
                <DockFold :is-shown="hasTopLine">
                    <div>
                        <DockTopLine
                            class="border-b"
                            :class="isOpen ? 'border-line' : 'border-transparent'"
                            :count="listedItems.length"
                            :waiting-count="waitingCount"
                            :is-open="isOpen"
                            @toggle="toggle"
                        />
                    </div>
                </DockFold>
                <DockFold :is-shown="isOpen && dock.overflowCount > 0">
                    <div class="border-b border-line px-2 py-1">
                        <SecondaryButton :aria-expanded="isOverflowOpen" data-dock-overflow @click="toggleOverflow">
                            {{
                                isOverflowOpen
                                    ? translate("core.frontend.text.folded_text.show_less")
                                    : dock.overflowLabel
                            }}
                        </SecondaryButton>
                    </div>
                </DockFold>
                <FoldRegion :is-open="isOpen">
                    <div
                        ref="list"
                        class="max-h-[50vh] has-[[data-tall-card]]:max-h-[60vh] overflow-x-hidden overflow-y-auto"
                        data-dock-list
                    >
                        <DockFold :is-shown="hasFinishedLine" @leaving="passFocusOn">
                            <FinishedCardsLine
                                class="border-b"
                                :class="shownItems.length > 0 ? 'border-line' : 'border-transparent'"
                                :items="finishedItems"
                                :close-all="dock.closeFinished"
                                @opened="revealOpened"
                                @leaving="passFocusOn"
                            />
                        </DockFold>
                        <DockFoldList :items="shownItems" @arrived="reveal" @leaving="passFocusOn">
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
