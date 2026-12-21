<script setup lang="ts">
import { usePage } from "@inertiajs/vue3";
import { computed, nextTick, onMounted, reactive, ref, useTemplateRef, watch } from "vue";
import ListGroup from "@components/list/ListGroup.vue";
import PanelListItem from "@components/list/PanelListItem.vue";
import type { ListItemGroupData, PanelItemData } from "@/generated/types/core";
import { keepGroupOpen, keepListPlace, keptGroupOpen, takeListPlace, type ListPlace } from "@shared/listPlaces";
import { translate } from "@shared/translate";
import { useSettledItems } from "@shared/useSettledItems";

/**
 * The items of a panel under the groups they name, or in one list when they name none. A group that has ended is folded
 * behind its count until a user opens it, or while nothing else is there. The way back from an item leads to the same
 * place, with that item selected.
 */

// ----------[ Types ]----------

type ShownGroup = { key: string; group: ListItemGroupData | null; count: number; items: PanelItemData[] };

// ----------[ Setup ]----------

const props = defineProps<{
    items: PanelItemData[];
}>();

const ADDRESS = usePage().url.split("?")[0];
const FIRST_COUNT = 20;

// ----------[ State ]----------

const list = useTemplateRef<HTMLElement>("list");
const pressed = reactive(new Map<string, boolean>());
const wholeGroups = reactive(new Set<string>());
const selectedKey = ref<string>();

// ----------[ Composables ]----------

const settled = useSettledItems(() => props.items);

// ----------[ Computed ]----------

const hasAllEnded = computed(() => settled.value.every((item) => item.group?.isFolded === true));

const groups = computed<ShownGroup[]>(() =>
    [...Map.groupBy(settled.value, (item) => item.group?.key ?? "")].map(([key, items]) => {
        const group = items[0].group;

        return { key, group, count: items.length, items: isOpen(group) ? firstOf(key, items) : [] };
    }),
);

// ----------[ Watchers ]----------

watch(settled, keepFocus);

// ----------[ Lifecycle ]----------

onMounted(returnToPlace);

// ----------[ Methods ]----------

function isOpen(group: ListItemGroupData | null): boolean {
    if (!group?.isFolded) return true;

    return pressed.get(group.key) ?? keptGroupOpen(ADDRESS, group.key) ?? hasAllEnded.value;
}

function firstOf(key: string, items: PanelItemData[]): PanelItemData[] {
    return wholeGroups.has(key) ? items : items.slice(0, FIRST_COUNT);
}

function setOpen(key: string, isGroupOpen: boolean): void {
    pressed.set(key, isGroupOpen);
    keepGroupOpen(ADDRESS, key, isGroupOpen);
}

function keepPlace(itemKey: string): void {
    keepListPlace(ADDRESS, { itemKey, scrollTop: scroller()?.scrollTop ?? 0 });
}

function returnToPlace(): void {
    const place = takeListPlace(ADDRESS);

    if (place === undefined) return;

    selectedKey.value = place.itemKey;

    // The visit that leads here sets the scroll of the whole page in the next frame; the list goes to its place after it.
    window.setTimeout(() => window.requestAnimationFrame(() => goTo(place)));
}

function goTo(place: ListPlace): void {
    scroller()?.scrollTo({ top: place.scrollTop });
    focusItem(place.itemKey);
}

async function keepFocus(): Promise<void> {
    const focused = document.activeElement?.closest<HTMLElement>("[data-panel-item]")?.dataset.panelItem;

    await nextTick();

    if (focused !== undefined) focusItem(focused);
}

function focusItem(key: string): void {
    if (document.activeElement !== document.body) return;

    list.value?.querySelector<HTMLElement>(`[data-panel-item="${key}"] a`)?.focus({ preventScroll: true });
}

function scroller(): HTMLElement | null {
    return list.value?.closest<HTMLElement>("[scroll-region]") ?? null;
}
</script>

<template>
    <div ref="list" data-panel-list>
        <TransitionGroup
            move-class="transition-transform duration-240 ease-out motion-reduce:transition-none"
            enter-active-class="transition-opacity duration-240 ease-out motion-reduce:transition-none"
            enter-from-class="opacity-0"
            leave-active-class="hidden"
        >
            <template v-for="shown in groups" :key="shown.key">
                <template v-if="shown.group">
                    <ListGroup
                        key="head"
                        :label="shown.group.label"
                        :count="shown.count"
                        :is-folding="shown.group.isFolded"
                        :open="isOpen(shown.group)"
                        @update:open="setOpen(shown.key, $event)"
                    />
                </template>
                <template v-for="item in shown.items" :key="item.key">
                    <PanelListItem :item="item" :selected="item.key === selectedKey" @click="keepPlace(item.key)" />
                </template>
                <template v-if="shown.items.length > 0 && shown.items.length < shown.count">
                    <button
                        key="older"
                        type="button"
                        class="block w-full px-4 py-2.5 text-left text-small text-text-3 hover:bg-hover hover:text-text focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-focus"
                        data-panel-list-older
                        @click="wholeGroups.add(shown.key)"
                    >
                        {{ translate("core.frontend.list.panel_list.show_older") }}
                    </button>
                </template>
            </template>
        </TransitionGroup>
    </div>
</template>
