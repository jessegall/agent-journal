<script setup lang="ts">
import { computed, nextTick, ref, useTemplateRef, watch } from "vue";
import IconButton from "@components/button/IconButton.vue";
import FoldRegion from "@components/layout/FoldRegion.vue";
import ChatDockFinished from "./ChatDockFinished.vue";
import DockedCard from "./DockedCard.vue";
import { useDockFolds } from "../../composables/useDockFolds";
import { useFloatingDockItems } from "../../composables/useFloatingDockItems";
import type { ChatDockData, DockItemData } from "@generated/types/chat";

/**
 * The cards docked above a chat's message box in one frame, the newest nearest it. Collapsed, it stays so until a card
 * it was collapsed without arrives; a new card arrives open and is scrolled to. Cards that are done share one line.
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
const arrivedKeys = ref<string[]>([]);

// ----------[ Composables ]----------

const folds = useDockFolds();
const { isFloating } = useFloatingDockItems();

// ----------[ Computed ]----------

const itemKeys = computed(() => props.dock.items.map((item) => item.key));
const dockedItems = computed(() => props.dock.items.filter((item) => !isFloating(item.key)));
const finishedItems = computed(() => dockedItems.value.filter(isFinished));
const hasFinishedLine = computed(() => finishedItems.value.length > 1);
const shownItems = computed(() => (hasFinishedLine.value ? dockedItems.value.filter(isLive) : dockedItems.value));
const isOpen = computed(() => !folds.isDockCollapsed(props.dock.chatKey, itemKeys.value));
const foldLabel = computed(() => (isOpen.value ? props.dock.foldLabel : props.dock.unfoldLabel));

// ----------[ Watchers ]----------

watch(() => [props.dock.chatKey, itemKeys.value] as const, showArrivals);

// ----------[ Methods ]----------

function isFinished(item: DockItemData): boolean {
    return item.card.status === "ended" && item.card.iconStatus !== "failed" && !item.isPinned;
}

function isLive(item: DockItemData): boolean {
    return !isFinished(item);
}

function toggle(): void {
    if (isOpen.value) return folds.collapseDock(props.dock.chatKey, itemKeys.value);

    folds.openDock(props.dock.chatKey);
}

function showArrivals(
    [chatKey, keys]: readonly [string, string[]],
    [chatKeyBefore, keysBefore]: readonly [string, string[]],
): void {
    const isSameChat = chatKey === chatKeyBefore;

    arrivedKeys.value = isSameChat ? keys.filter((key) => !keysBefore.includes(key)) : [];

    if (arrivedKeys.value.length) void nextTick(scrollToNewest);
}

function scrollToNewest(): void {
    const isStill = window.matchMedia("(prefers-reduced-motion: reduce)").matches;

    list.value?.scrollTo({ top: list.value.scrollHeight, behavior: isStill ? "instant" : "smooth" });
}

function focusAfterClose(index: number): void {
    void nextTick(() => focusNext(index));
}

function focusNext(index: number): void {
    const closes = list.value?.querySelectorAll<HTMLElement>("[data-dock-close]") ?? [];
    const next = closes[index + 1] ?? closes[index - 1];

    if (next) return next.focus();

    emit("emptied");
}
</script>

<template>
    <template v-if="dockedItems.length">
        <section class="relative flex flex-col gap-1.5" :aria-label="dock.label" data-chat-dock>
            <div :class="isOpen ? 'absolute right-0 bottom-full' : 'flex items-center justify-end'">
                <IconButton
                    :icon="isOpen ? 'chevron-down' : 'chevron'"
                    size="xs"
                    :label="foldLabel"
                    :expanded="isOpen"
                    data-dock-fold
                    @click="toggle"
                />
            </div>
            <FoldRegion :is-open="isOpen">
                <div
                    ref="list"
                    class="@container flex max-h-[33vh] flex-col divide-y divide-line overflow-y-auto rounded-[10px] border border-line bg-bg-2"
                    data-dock-list
                >
                    <template v-if="hasFinishedLine">
                        <ChatDockFinished
                            :items="finishedItems"
                            :open-label="dock.openLabel"
                            @closed="focusAfterClose(0)"
                        />
                    </template>
                    <template v-for="(item, index) in shownItems" :key="item.key">
                        <DockedCard
                            :class="arrivedKeys.includes(item.key) && 'dock-card-arrive'"
                            :item="item"
                            :open-label="dock.openLabel"
                            @closed="focusAfterClose(index)"
                        />
                    </template>
                </div>
            </FoldRegion>
        </section>
    </template>
</template>

<style>
.dock-card-arrive {
    animation: dock-card-arrive 240ms var(--ease-journal);
}

@keyframes dock-card-arrive {
    from {
        opacity: 0;
        transform: translateY(6px);
    }
}
</style>
