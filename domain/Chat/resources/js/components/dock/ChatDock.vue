<script setup lang="ts">
import { router } from "@inertiajs/vue3";
import { computed, nextTick, ref, useTemplateRef, watch } from "vue";
import SecondaryButton from "@components/button/SecondaryButton.vue";
import FoldRegion from "@components/layout/FoldRegion.vue";
import { isAsked } from "@shared/askedActions";
import { translate } from "@shared/translate";
import type { ChatDockData, DockItemData } from "@generated/types/chat";
import { useDockFolds } from "../../composables/useDockFolds";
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
 * folds the dock until a new card arrives, open and scrolled to. Cards that are done share one line; one that has a
 * place in the chat is folded and stays apart from that line. It is mounted anew for another chat.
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
const isOverflowOpen = ref(false);
const frontFinishedKey = ref<string>();

// ----------[ Composables ]----------

const folds = useDockFolds();
const { isFloating } = useFloatingDockItems();
const { nameOf } = useConversationHost();

// ----------[ Computed ]----------

const openItems = computed(() => props.dock.items.filter((item) => !isClosing(item)));
const itemKeys = computed(() => openItems.value.map((item) => item.key));
const dockedItems = computed(() => openItems.value.filter((item) => !isFloating(item.key)));
const waitingCount = computed(() => dockedItems.value.filter(waitsForViewer).length);
const finishedItems = computed(() => dockedItems.value.filter(joinsFinished));
const hasFinishedLine = computed(() => finishedItems.value.length > 1);

const olderItems = computed(() => {
    if (!isOverflowOpen.value || props.dock.overflowCount === 0) return [];

    return (props.overflow ?? []).filter(({ key, close }) =>
        !itemKeys.value.includes(key) && !isFloating(key) && !isAsked(close),
    );
});
const shownItems = computed(() => {
    const visible = hasFinishedLine.value ? dockedItems.value.filter((item) => !joinsFinished(item)) : dockedItems.value;

    return [...olderItems.value, ...visible];
});

const hasTopLine = computed(() => dockedItems.value.length > 1);
const isOpen = computed(() => !hasTopLine.value || !folds.isDockCollapsed(props.dock.chatKey, itemKeys.value));

// ----------[ Watchers ]----------

watch(dockedItems, (items, previous) => {
    const newest = items.at(-1);
    const previousNewest = previous.at(-1);

    if (!newest || (previousNewest && newest.shownAt <= previousNewest.shownAt)) return;

    frontFinishedKey.value = newest.isFinished ? newest.key : undefined;
    folds.openDock(props.dock.chatKey);
    void nextTick(() => revealOpened(newest.key));
});

// ----------[ Methods ]----------

function isClosing(item: DockItemData): boolean {
    return isAsked(item.close) || (item.isFinished && isAsked(props.dock.closeFinished));
}

function joinsFinished(item: DockItemData): boolean {
    return item.isFinished && !item.place && item.key !== frontFinishedKey.value && !waitsForViewer(item);
}

function toggle(): void {
    if (isOpen.value) return folds.collapseDock(props.dock.chatKey, itemKeys.value);

    folds.openDock(props.dock.chatKey);
}

function toggleOverflow(): void {
    isOverflowOpen.value = !isOverflowOpen.value;

    if (isOverflowOpen.value && props.overflow === undefined) {
        router.reload({ only: [nameOf("dockOverflow")], preserveErrors: true });
    }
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
    <DockFold class="-mb-1.5" :is-shown="dockedItems.length > 0" @leaving="passFocusOn">
        <section :aria-label="dock.label" data-chat-dock>
            <div class="@container mb-1.5 overflow-clip rounded-[10px] border border-line bg-bg-2">
                <DockFold :is-shown="hasTopLine">
                    <div>
                        <DockTopLine
                            class="border-b"
                            :class="isOpen ? 'border-line' : 'border-transparent'"
                            :count="dockedItems.length"
                            :waiting-count="waitingCount"
                            :is-open="isOpen"
                            @toggle="toggle"
                        />
                    </div>
                </DockFold>
                <DockFold :is-shown="isOpen && dock.overflowCount > 0">
                    <div class="border-b border-line px-2 py-1">
                        <SecondaryButton
                            :aria-expanded="isOverflowOpen"
                            data-dock-overflow
                            @click="toggleOverflow"
                        >
                            {{
                                isOverflowOpen
                                    ? translate("core.frontend.text.folded_text.show_less")
                                    : dock.overflowLabel
                            }}
                        </SecondaryButton>
                    </div>
                </DockFold>
                <FoldRegion :is-open="isOpen">
                    <div ref="list" class="max-h-[50vh] overflow-x-hidden overflow-y-auto" data-dock-list>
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
