<script setup lang="ts">
import { computed, nextTick, onMounted, reactive, ref, useTemplateRef, watch } from "vue";
import BaseButton from "@components/button/BaseButton.vue";
import { hasEnded } from "@components/list/hasEnded";
import ListGroup from "@components/list/ListGroup.vue";
import PanelListItem from "@components/list/PanelListItem.vue";
import type { ListItemGroupData, PanelItemData } from "@/generated/types/core";
import { isBeingDeleted } from "@shared/askedActions";
import { keepStored, readStored } from "@shared/browserStorage";
import { keepListPosition, takeListPosition, type ListPosition } from "@shared/listPositions";
import { translate } from "@shared/translate";
import { showPanelViewOptions } from "@shared/panelViewOptions";
import { usePanelListPlace } from "@shared/panelListPlace";
import { usePanelListPages } from "@shared/usePanelListPages";
import { usePanelListView } from "@shared/usePanelListView";
import { useSettledItems } from "@shared/useSettledItems";

/**
 * The items of a panel under the groups they name, or in one list when they name none. A group stays folded or open as
 * a user left it; one that has ended starts folded, unless nothing else is there. Its older items are read a page at a
 * time. The way back from an item leads back to that item, with it selected.
 */

// ----------[ Types ]----------

type ShownGroup = {
    key: string;
    group: ListItemGroupData | null;
    count: number;
    items: PanelItemData[];
    hasOlder: boolean;
};

// ----------[ Setup ]----------

const props = defineProps<{
    items: PanelItemData[];
    olderCounts: Record<string, number>;
}>();

const OPEN = "open";
const UNGROUPED = "ungrouped";

// ----------[ State ]----------

const list = useTemplateRef<HTMLElement>("list");
const pressed = reactive(new Map<string, boolean>());
const selectedKey = ref<string>();
const isResizing = ref(false);

// ----------[ Composables ]----------

const PLACE = usePanelListPlace();
const settled = useSettledItems(() => props.items.filter((item) => !isBeingDeleted(item.key)));
const { showOlder } = usePanelListPages(() => props.items, PLACE.valueName("items"));
const { size, parts, options } = usePanelListView(PLACE.name, () => props.items);

// ----------[ Computed ]----------

const hasAllEnded = computed(() => settled.value.every(hasEnded));

const groups = computed<ShownGroup[]>(() =>
    [...Map.groupBy(settled.value, (item) => item.group?.key ?? UNGROUPED)].map(([key, items]) => {
        const group = items[0].group;
        const olderCount = props.olderCounts[key] ?? 0;
        const isShown = isOpen(group);

        return {
            key,
            group,
            count: items.length + olderCount,
            items: isShown ? items : [],
            hasOlder: isShown && olderCount > 0,
        };
    }),
);

// ----------[ Watchers ]----------

watch(settled, keepFocus);
watch([size, parts], keepPlace);

// ----------[ Lifecycle ]----------

showPanelViewOptions(() => options.value);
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
    return `panel-group.${PLACE.name}.${group}`;
}

function setOpen(key: string, isGroupOpen: boolean): void {
    pressed.set(key, isGroupOpen);
    keepStored("local", storageKeyOf(key), isGroupOpen ? OPEN : "folded");
}

function keepPosition(itemKey: string): void {
    keepListPosition(PLACE.address, { itemKey, scrollTop: scroller()?.scrollTop ?? 0 });
}

function returnToPosition(): void {
    const position = takeListPosition(PLACE.address);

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
            enter-active-class="transition-[opacity,translate] duration-240 ease-out motion-reduce:transition-none"
            enter-from-class="opacity-0 has-data-item-mark:-translate-x-1.5"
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
                        @click="keepPosition(item.key)"
                    />
                </template>
                <template v-if="shown.hasOlder">
                    <BaseButton
                        key="older"
                        class="block w-full px-4 py-2.5 text-left text-small text-text-3 hover:bg-hover hover:text-text focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-focus"
                        data-panel-list-older
                        @click="showOlder(shown.key)"
                    >
                        {{ translate("core.frontend.list.panel_list.show_older") }}
                    </BaseButton>
                </template>
            </template>
        </TransitionGroup>
    </div>
</template>
