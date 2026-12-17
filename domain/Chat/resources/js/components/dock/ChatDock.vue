<script setup lang="ts">
import { computed, nextTick, useTemplateRef } from "vue";
import IconButton from "@components/button/IconButton.vue";
import DockedCard from "./DockedCard.vue";
import { useStoredChoice } from "@shared/useStoredChoice";
import { useFloatingDockItems } from "../../composables/useFloatingDockItems";
import type { ChatDockData } from "@generated/types/chat";

/**
 * The cards docked above a chat's message box, the newest nearest it; folded or open as this browser last left it.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    dock: ChatDockData;
}>();

const emit = defineEmits<{
    emptied: [];
}>();

const FOLD_CHOICES = ["open", "folded"] as const;

// ----------[ State ]----------

const list = useTemplateRef<HTMLElement>("list");

// ----------[ Composables ]----------

const fold = useStoredChoice("chat.dock.fold", FOLD_CHOICES);
const { isFloating } = useFloatingDockItems();

// ----------[ Computed ]----------

const isOpen = computed(() => fold.value === "open");
const dockedItems = computed(() => props.dock.items.filter((item) => !isFloating(item.key)));
const foldLabel = computed(() => (isOpen.value ? props.dock.foldLabel : props.dock.unfoldLabel));

// ----------[ Methods ]----------

function toggle(): void {
    fold.value = isOpen.value ? "folded" : "open";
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
            <template v-if="isOpen">
                <div ref="list" class="flex max-h-[33vh] flex-col gap-1.5 overflow-y-auto motion-safe:transition-all">
                    <template v-for="(item, index) in dockedItems" :key="item.key">
                        <DockedCard :item="item" :open-label="dock.openLabel" @closed="focusAfterClose(index)" />
                    </template>
                </div>
            </template>
        </section>
    </template>
</template>
