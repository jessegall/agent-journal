<script setup lang="ts">
import { usePage } from "@inertiajs/vue3";
import { computed, nextTick, onMounted, reactive, ref, useTemplateRef, watch } from "vue";
import BaseButton from "@components/button/BaseButton.vue";
import ListGroup from "@components/list/ListGroup.vue";
import PanelListItem from "@components/list/PanelListItem.vue";
import type { ListItemGroupData, PanelItemData } from "@/generated/types/core";
import { isBeingDeleted } from "@shared/askedActions";
import { keepStored, readStored } from "@shared/browserStorage";
import { keepListPosition, takeListPosition, type ListPosition } from "@shared/listPositions";
import { translate } from "@shared/translate";
import { showPanelViewOptions } from "@shared/panelViewOptions";
import { usePanelListView } from "@shared/usePanelListView";
import { useSettledItems } from "@shared/useSettledItems";

/**
 * The items of a panel under the groups they name, or in one list when they name none. Every group folds behind its count,
 * and stays the way a user left it, in the same panel of every chat. One that has ended is folded until a user opens it, or
 * while nothing else is there. The way back from an item leads back to that item, with it selected.
 */

// ----------[ Types ]----------

type ShownGroup = {
    key: string;
    group: ListItemGroupData | null;
    count: number;
    items: PanelItemData[];
    hidesOlder: boolean;
};

// ----------[ Setup ]----------

const props = defineProps<{
    items: PanelItemData[];
    oneLine?: boolean;
}>();

const FIRST_COUNT = 20;
const OPEN = "open";

// ----------[ State ]----------

const list = useTemplateRef<HTMLElement>("list");
const pressed = reactive(new Map<string, boolean>());
const wholeGroups = reactive(new Set<string>());
const selectedKey = ref<string>();
const isResizing = ref(false);

// ----------[ Composables ]----------

const ADDRESS = usePage().url.split("?")[0];
const PANEL = ADDRESS.split("/").pop();
const settled = useSettledItems(() => props.items.filter((item) => !isBeingDeleted(item.key)));
const { size, parts, options } = usePanelListView(PANEL ?? "", () => props.items);

showPanelViewOptions(() => options.value);

// ----------[ Computed ]----------

const hasAllEnded = computed(() => settled.value.every((item) => item.group?.isFolded === true));

const groups = computed<ShownGroup[]>(() =>
    [...Map.groupBy(settled.value, (item) => item.group?.key ?? "")].map(([key, items]) => {
        const group = items[0].group;

        const shown = isOpen(group) ? firstOf(key, items) : [];
        const hidesOlder = shown.length > 0 && shown.length < items.length;

        return { key, group, count: items.length, items: shown, hidesOlder };
    }),
);

// ----------[ Watchers ]----------

watch(settled, keepFocus);
watch([size, parts], keepPlace);

// ----------[ Lifecycle ]----------

onMounted(readFolds);
onMounted(returnToPosition);

// ----------[ Methods ]----------

function isOpen(group: ListItemGroupData | null): boolean {
    if (group === null) return true;

    return pressed.get(group.key) ?? (!group.isFolded || hasAllEnded.value);
}

function readFolds(): void {
    for (const { key } of groups.value) {
        const stored = readStored("local", storageKeyOf(key));

        if (stored) pressed.set(key, stored === OPEN);
    }
}

function storageKeyOf(group: string): string {
    return `panel-group.${PANEL}.${group}`;
}

function firstOf(key: string, items: PanelItemData[]): PanelItemData[] {
    return wholeGroups.has(key) ? items : items.slice(0, FIRST_COUNT);
}

function setOpen(key: string, isGroupOpen: boolean): void {
    pressed.set(key, isGroupOpen);
    keepStored("local", storageKeyOf(key), isGroupOpen ? OPEN : "folded");
}

function keepPosition(itemKey: string): void {
    keepListPosition(ADDRESS, { itemKey, scrollTop: scroller()?.scrollTop ?? 0 });
}

function returnToPosition(): void {
    const position = takeListPosition(ADDRESS);

    if (position === undefined) return;

    selectedKey.value = position.itemKey;

    afterPageScroll(() => goTo(position));
}

function afterPageScroll(run: () => void): void {
    window.setTimeout(() => window.requestAnimationFrame(run));
}

function goTo(position: ListPosition): void {
    scroller()?.scrollTo({ top: position.scrollTop });
    focusItem(position.itemKey);
}

async function keepFocus(): Promise<void> {
    const focused = document.activeElement?.closest<HTMLElement>("[data-panel-item]")?.dataset.panelItem;
    const isOnSetting = Boolean(document.activeElement?.closest("[data-setting-menu]"));

    await nextTick();

    if (focused !== undefined) focusItem(focused, isOnSetting ? "[data-setting-menu] button" : "a");
}

// The first item in view stays where it is when the lines become higher or lower, without sliding there.
async function keepPlace(): Promise<void> {
    const pane = scroller();
    const top = pane?.getBoundingClientRect().top ?? 0;
    const first = [...(list.value?.querySelectorAll<HTMLElement>("[data-panel-item]") ?? [])].find(
        (item) => item.getBoundingClientRect().bottom > top,
    );

    if (pane === null || first === undefined) return;

    const before = first.getBoundingClientRect().top;

    isResizing.value = true;
    await nextTick();
    if (pane.scrollTop > 0) pane.scrollTop += first.getBoundingClientRect().top - before;
    isResizing.value = false;
}

function focusItem(key: string, part = "a"): void {
    if (document.activeElement !== document.body) return;

    list.value?.querySelector<HTMLElement>(`[data-panel-item="${key}"] ${part}`)?.focus({ preventScroll: true });
}

function scroller(): HTMLElement | null {
    return list.value?.closest<HTMLElement>("[scroll-region]") ?? null;
}
</script>

<template>
    <div ref="list" data-panel-list>
        <TransitionGroup
            :move-class="
                isResizing ? undefined : 'transition-transform duration-240 ease-out motion-reduce:transition-none'
            "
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
                        :size="size"
                        is-folding
                        :open="isOpen(shown.group)"
                        @update:open="setOpen(shown.key, $event)"
                    />
                </template>
                <template v-for="item in shown.items" :key="item.key">
                    <PanelListItem
                        :item="item"
                        :size="size"
                        :parts="parts"
                        :selected="item.key === selectedKey"
                        :one-line="oneLine"
                        @click="keepPosition(item.key)"
                    />
                </template>
                <template v-if="shown.hidesOlder">
                    <BaseButton
                        key="older"
                        class="block w-full px-4 py-2.5 text-left text-small text-text-3 hover:bg-hover hover:text-text focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-focus"
                        data-panel-list-older
                        @click="wholeGroups.add(shown.key)"
                    >
                        {{ translate("core.frontend.list.panel_list.show_older") }}
                    </BaseButton>
                </template>
            </template>
        </TransitionGroup>
    </div>
</template>
