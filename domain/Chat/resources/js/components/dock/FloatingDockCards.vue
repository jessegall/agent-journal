<script setup lang="ts">
import { computed, nextTick, ref, watch } from "vue";
import { router, usePage } from "@inertiajs/vue3";
import IconButton from "@components/button/IconButton.vue";
import RecordCard from "@components/display/RecordCard.vue";
import FloatingWindow from "@components/layout/FloatingWindow.vue";
import type { WindowPosition } from "@components/layout/FloatingWindow.vue";
import { useFloatingDockItems } from "../../composables/useFloatingDockItems";
import type { DockItemData } from "@generated/types/chat";
import { translate } from "@shared/translate";
import { useMediaMatch } from "@shared/useMediaMatch";
import Select from "@components/form/Select.vue";

/**
 * The docked cards this tab floats as windows over every page, each with where it comes from and Dock back.
 */

// ----------[ Setup ]----------

const DOCK_BACK_LABEL = translate("chat.frontend.dock.dock_back");
const ITEMS_HEADER = "X-Floating-Dock-Items";
const PHONE_SCREEN = "(max-width: 599px)";
const RESIZE_LABEL = translate("chat.frontend.dock.resize");

// ----------[ State ]----------

const chosenKey = ref<string | null>(null);
const windows = ref<Record<string, InstanceType<typeof FloatingWindow> | null>>({});

// ----------[ Composables ]----------

const page = usePage<{ floatingDockItems?: DockItemData[] }>();
const { floating, lastUndocked, dockBack, move } = useFloatingDockItems();
const isPhoneScreen = useMediaMatch(PHONE_SCREEN);

// ----------[ Computed ]----------

const keys = computed(() => floating.value.map((item) => item.key).join(","));

const shownItems = computed(() =>
    (page.props.floatingDockItems ?? []).filter((item) => keys.value.split(",").includes(item.key)),
);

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

    router.reload({ only: ["floatingDockItems"], headers: { [ITEMS_HEADER]: named } });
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
        <FloatingWindow
            :ref="(window) => (windows[item.key] = window as InstanceType<typeof FloatingWindow> | null)"
            :title="item.fromLabel"
            :is-at-bottom="isPhoneScreen"
            :resize-label="RESIZE_LABEL"
            :position="positionOf(item.key)"
            data-floating-dock-card
            @update:position="move(item.key, $event)"
        >
            <template #controls>
                <template v-if="isPhoneScreen && switchOptions.length > 1">
                    <Select v-model="chosenKey" :options="switchOptions" data-floating-switch />
                </template>
                <IconButton
                    icon="chevron-down"
                    size="xs"
                    :label="DOCK_BACK_LABEL"
                    data-dock-back
                    @click="returnToDock(item.key)"
                />
            </template>
            <RecordCard :card="item.card" />
        </FloatingWindow>
    </template>
</template>
