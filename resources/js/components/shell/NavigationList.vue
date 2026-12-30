<script setup lang="ts">
import { computed, onBeforeUnmount, watch } from "vue";
import { useCurrentNavigation } from "@/composables/useCurrentNavigation";
import { useMenuFolds } from "@/composables/useMenuFolds";
import { useAppContext } from "@/framework/appContext";
import type { NavigationGroupData, NavigationPlaceData, NavigationRowData } from "@/generated/types/all";
import SidebarGroup from "./SidebarGroup.vue";
import SidebarItem from "./SidebarItem.vue";
import SidebarPlace from "./SidebarPlace.vue";
import SpotlightRow from "./SpotlightRow.vue";
import { translate } from "@shared/translate";

/**
 * The navigation the server merged for this user, in its order with room between its sections: first what the slot gives,
 * then the pages and the rows of records, those of a group together, and the bottom items in their own region with the
 * Spotlight below them. The sidebar draws it, and the phone's sheet draws it again. A press on a row closes no rows above
 * it until the mouse leaves the menu.
 */

// ----------[ Types ]----------

type NavigationBlock = {
    key: string;
    section: string;
    group: NavigationGroupData | null;
    places: NavigationPlaceData[];
};

// ----------[ Setup ]----------

defineProps<{
    isMini: boolean;
}>();

// ----------[ Composables ]----------

const { navigation, navigationRows } = useAppContext();
const { currentKey, isCurrentIn, holds } = useCurrentNavigation();
const folds = useMenuFolds();

// ----------[ Computed ]----------

const blocks = computed(() => blocksOf(navigation.value.places.filter(holdsSomething)));
const bottomItems = computed(() => navigation.value.items.filter((root) => root.isInSidebar && root.isAtBottom));
const inside = computed(() => new Set([...groupsInside(), ...rowsInside()]));

// ----------[ Watchers ]----------

watch(inside, folds.leaveAllBut, { immediate: true });

// ----------[ Lifecycle ]----------

onBeforeUnmount(folds.release);

// ----------[ Methods ]----------

function holdsSomething(place: NavigationPlaceData): boolean {
    return !place.holdsRows || (navigationRows.value[place.key] ?? []).length > 0;
}

function blocksOf(places: NavigationPlaceData[]): NavigationBlock[] {
    const found: NavigationBlock[] = [];

    for (const place of places) {
        const group = navigation.value.groups.find(({ key }) => key === place.group) ?? null;
        const previous = found.at(-1);

        if (group !== null && previous?.section === group.key) {
            previous.places.push(place);
        } else {
            found.push({ key: group?.key ?? place.key, section: place.group, group, places: [place] });
        }
    }

    return found;
}

function groupsInside(): string[] {
    return blocks.value
        .filter((block) => block.group !== null && block.places.some(isCurrentIn))
        .map((block) => `group:${block.key}`);
}

function rowsInside(): string[] {
    return Object.entries(navigationRows.value).flatMap(([place, rows]) =>
        rowsHolding(rows).map((row) => `row:${place}:${row.url}`),
    );
}

/** The rows, at every level, that are the open one or hold it. */
function rowsHolding(rows: NavigationRowData[]): NavigationRowData[] {
    return rows.filter(holds).flatMap((row) => [row, ...rowsHolding(row.rows)]);
}

/** Holds what is open above a row the mouse presses; an arrow moves nothing above itself. */
function onPress(event: MouseEvent): void {
    const pressed = event.target as Element;

    if (event.detail === 0 || pressed.closest("[data-fold-key]")) return;

    folds.holdAbove(event.currentTarget as Element, pressed);
}

function startsSection(index: number): boolean {
    return index > 0 && blocks.value[index].section !== blocks.value[index - 1].section;
}
</script>

<template>
    <nav
        class="flex min-h-0 flex-1 [scrollbar-width:none] flex-col gap-px overflow-y-auto px-2 pt-1 pb-2 max-[760px]:gap-0 max-[760px]:px-1.5 max-[760px]:pb-5 max-[760px]:mask-t-from-[calc(100%-36px)]"
        :aria-label="translate('core.frontend.shell.navigation_list.pages')"
        @click.capture="onPress"
        @pointerleave="folds.release"
    >
        <slot />
        <template v-for="(block, index) in blocks" :key="block.key">
            <template v-if="startsSection(index)">
                <div class="h-[13px] flex-none max-[760px]:h-2" data-navigation-section />
            </template>
            <template v-if="block.group">
                <SidebarGroup :group="block.group" :is-mini="isMini" :holds-current="block.places.some(isCurrentIn)">
                    <template v-for="place in block.places" :key="place.key">
                        <SidebarPlace :place="place" :is-mini="isMini" :depth="block.group.icon === null ? 0 : 1" />
                    </template>
                </SidebarGroup>
            </template>
            <template v-else>
                <SidebarPlace :place="block.places[0]" :is-mini="isMini" :depth="0" />
            </template>
        </template>
    </nav>
    <nav
        class="flex flex-none flex-col gap-px px-2 pt-1.5 max-[760px]:gap-0 max-[760px]:px-1.5"
        :aria-label="translate('core.frontend.shell.navigation_list.more_pages')"
    >
        <template v-for="item in bottomItems" :key="item.key">
            <SidebarItem :item="item" :current-key="currentKey" :is-mini="isMini" :depth="0" />
        </template>
        <SpotlightRow :is-mini="isMini" />
    </nav>
</template>
