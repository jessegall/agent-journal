<script setup lang="ts">
import { reloadAutomatically } from "@shared/automaticRequests";
import { computed, nextTick, ref, watch } from "vue";
import { usePage } from "@inertiajs/vue3";
import type { WindowPosition } from "@components/layout/FloatingWindow.vue";
import FloatingDockCard from "./FloatingDockCard.vue";
import { useFloatingDockItems } from "../../composables/useFloatingDockItems";
import type { DockItemData } from "@generated/types/chat";
import { useMediaMatch } from "@shared/useMediaMatch";
import { isRevealed } from "@shared/protectedView";

/**
 * The docked cards this tab floats as windows over every page, each with where it comes from and Dock back.
 */

// ----------[ Setup ]----------

const ITEMS_HEADER = "X-Floating-Dock-Items";
const PHONE_SCREEN = "(max-width: 599px)";

// ----------[ State ]----------

const chosenKey = ref<string | null>(null);
let latestOpening = 0;
const windows = ref<Record<string, InstanceType<typeof FloatingDockCard> | null>>({});

// ----------[ Composables ]----------

const page = usePage<{ floatingDockItems?: DockItemData[] }>();
const { floating, lastUndocked, drop, dockBack, move } = useFloatingDockItems();
const isPhoneScreen = useMediaMatch(PHONE_SCREEN);

// ----------[ Computed ]----------

const keys = computed(() => floating.value.map((item) => item.key).join(","));
const repliedItems = computed(() => (isRevealed("floatingDockItems") ? (page.props.floatingDockItems ?? []) : []));
const shownItems = computed(() => repliedItems.value.filter((item) => keys.value.split(",").includes(item.key)));

const visibleItems = computed(() =>
    isPhoneScreen.value ? shownItems.value.filter(isChosen).slice(0, 1) : shownItems.value,
);

const switchOptions = computed(() => shownItems.value.map((item) => ({ value: item.key, label: item.card.title })));

// ----------[ Watchers ]----------

watch(keys, readItems, { immediate: true });
watch(shownItems, focusUndocked);

// ----------[ Methods ]----------

function readItems(named: string): void {
    if (!named) return;

    const requested = named.split(",");
    const opening = ++latestOpening;

    reloadAutomatically({
        only: ["floatingDockItems"],
        headers: { [ITEMS_HEADER]: named },
        onSuccess: () => dropGone(requested, opening),
    });
}

function dropGone(requested: string[], opening: number): void {
    if (opening !== latestOpening) return;

    const replied = (page.props.floatingDockItems ?? []).map((item) => item.key);

    drop(requested.filter((key) => !replied.includes(key)));
}

function isChosen(item: DockItemData): boolean {
    return item.key === (chosenKey.value ?? shownItems.value.at(-1)?.key);
}

function focusUndocked(): void {
    const key = lastUndocked.value;

    if (!key) return;

    lastUndocked.value = null;
    chosenKey.value = key;
    void nextTick(() => windows.value[key]?.focusTitle());
}

function returnToDock(key: string): void {
    dockBack(key);
    void nextTick(() => focusDockedCard(key));
}

function focusDockedCard(key: string): void {
    document.querySelector<HTMLElement>(`[data-dock-key="${key}"] button`)?.focus();
}

function positionOf(key: string): WindowPosition {
    const item = floating.value.find((candidate) => candidate.key === key);

    return item ? item.position : { left: 96, top: 96, width: 360, height: 260 };
}
</script>

<template>
    <template v-for="item in visibleItems" :key="item.key">
        <FloatingDockCard
            :ref="(card) => (windows[item.key] = card as InstanceType<typeof FloatingDockCard> | null)"
            v-model:chosen-key="chosenKey"
            :item="item"
            :position="positionOf(item.key)"
            :is-at-bottom="isPhoneScreen"
            :switch-options="switchOptions"
            @move="move(item.key, $event)"
            @dock-back="returnToDock(item.key)"
        />
    </template>
</template>
