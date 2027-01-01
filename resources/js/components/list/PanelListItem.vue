<script setup lang="ts">
import { Link } from "@inertiajs/vue3";
import { computed } from "vue";
import HoverItemMenu from "@components/list/HoverItemMenu.vue";
import ListItem from "@components/list/ListItem.vue";
import ListItemFacts from "@components/list/ListItemFacts.vue";
import PanelItemColumns from "@components/list/PanelItemColumns.vue";
import PanelItemIcon from "@components/list/PanelItemIcon.vue";
import PanelItemLines from "@components/list/PanelItemLines.vue";
import PanelItemMark from "@components/list/PanelItemMark.vue";
import PanelItemNote from "@components/list/PanelItemNote.vue";
import PanelItemSetting from "@components/list/PanelItemSetting.vue";
import PanelItemTitle from "@components/list/PanelItemTitle.vue";
import type { PanelItemData } from "@/generated/types/core";
import { useShownPaths } from "@shared/shownPath";
import type { PanelListPart, PanelListSize } from "@shared/usePanelListView";

/**
 * An item of a list in a panel, in the size and with the parts the user chose, and quiet once it has ended. One with a
 * product mark has words of its own, on three lines or on one when compact, and shows no title under the pointer. The
 * dots of its menu take over from the note under the pointer, and stand beside it where there is no pointer. One with
 * facts draws them as its second line, with the priority's button over its place there.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    item: PanelItemData;
    size: PanelListSize;
    parts: PanelListPart[];
    selected?: boolean;
}>();

const TWO_LINE_HEIGHTS = { compact: undefined, normal: "h-13.5 py-0!", large: "h-16 py-0!" };
const THREE_LINE_HEIGHTS = { compact: undefined, normal: "h-17 py-0!", large: "h-20 py-0!" };
const MENU_POSITIONS = { compact: "middle", normal: "firstLine", large: "largeFirstLine" } as const;
const PRIORITY_PLACES = { compact: "-bottom-px left-8.5", normal: "bottom-1.25 left-13", large: "bottom-2 left-14.5" };
const PRIORITY_SIZES = { compact: "compact", normal: "normal", large: "normal" } as const;

// ----------[ Composables ]----------

const { shown } = useShownPaths();

// ----------[ Computed ]----------

const showsPriority = computed(() => props.item.facts !== null && props.parts.includes("priority"));
const showsDetails = computed(() => props.parts.includes("line"));
const hasFacts = computed(() => props.item.facts !== null && (showsPriority.value || showsDetails.value));
const hasLine = computed(() => hasFacts.value || (props.item.line !== null && showsDetails.value));
const hasMediumTitle = computed(() => hasLine.value && props.size !== "compact");

const hasNote = computed(
    () => props.item.note !== null || props.item.noteTime !== null || Boolean(props.item.focus?.since),
);

const hasTrail = computed(() => hasNote.value || props.item.contextMenu !== null);

const markedHeight = computed(() => {
    if (!props.item.mark) return undefined;

    return (props.item.aside ? THREE_LINE_HEIGHTS : TWO_LINE_HEIGHTS)[props.size];
});

const menuPosition = computed(() => (props.item.mark ? MENU_POSITIONS[props.size] : "middle"));
</script>

<template>
    <div class="group/item relative scroll-my-8" :data-panel-item="item.key">
        <component
            :is="item.href ? Link : 'div'"
            :href="item.href ?? undefined"
            class="group/link block outline-none"
            preserve-scroll
            preserve-state
            :data-context-menu="item.contextMenu?.mark"
        >
            <ListItem
                variant="panel"
                :size="size"
                :opens="Boolean(item.href)"
                static
                :class="markedHeight"
                :selected="selected"
                :dim="item.hasEnded"
                :title="item.mark ? undefined : shown(item.label)"
            >
                <template v-if="item.mark || item.icon" #lead>
                    <template v-if="item.mark">
                        <PanelItemMark :mark="item.mark" :status="item.iconStatus" :size="size" />
                    </template>
                    <template v-else>
                        <PanelItemIcon :item="item" :size="size" :has-line="hasLine" />
                    </template>
                </template>
                <template v-if="item.mark" #words>
                    <template v-if="size === 'compact'">
                        <PanelItemColumns :item="item" :has-line="hasLine" :selected="selected" />
                    </template>
                    <template v-else>
                        <PanelItemLines :item="item" :size="size" :has-line="hasLine" :selected="selected" />
                    </template>
                </template>
                <template #title><PanelItemTitle :item="item" :is-medium="hasMediumTitle" /></template>
                <template v-if="hasLine" #subline>
                    <template v-if="item.facts && hasFacts">
                        <ListItemFacts
                            :facts="item.facts"
                            :shows-priority="showsPriority"
                            :shows-details="showsDetails"
                        />
                    </template>
                    <template v-else>{{ shown(item.line ?? "") }}</template>
                </template>
                <template v-if="hasTrail && !item.mark" #trail>
                    <PanelItemNote :item="item" :size="size" :selected="selected" />
                </template>
            </ListItem>
        </component>
        <template v-if="item.facts && showsPriority && !item.mark">
            <div class="absolute z-1 flex" :class="PRIORITY_PLACES[size]">
                <PanelItemSetting
                    :size="PRIORITY_SIZES[size]"
                    :setting="item.facts.priority"
                    :subject="shown(item.label)"
                />
            </div>
        </template>
        <template v-if="item.contextMenu">
            <HoverItemMenu
                class="right-3"
                :class="{ 'pointer-coarse:hidden': size === 'compact' }"
                :mark="item.contextMenu.mark"
                :position="menuPosition"
                :subject="shown(item.label)"
            />
        </template>
    </div>
</template>
