<script setup lang="ts">
import { Link } from "@inertiajs/vue3";
import { computed } from "vue";
import HoverItemMenu from "@components/list/HoverItemMenu.vue";
import ListItem from "@components/list/ListItem.vue";
import PanelItemIcon from "@components/list/PanelItemIcon.vue";
import PanelItemMark from "@components/list/PanelItemMark.vue";
import PanelItemNote from "@components/list/PanelItemNote.vue";
import PanelItemSetting from "@components/list/PanelItemSetting.vue";
import PanelItemTitle from "@components/list/PanelItemTitle.vue";
import type { PanelItemData } from "@/generated/types/core";
import { useShownPaths } from "@shared/shownPath";
import type { PanelListPart, PanelListSize } from "@shared/usePanelListView";

/**
 * An item of a list in a panel, led by its icon or a product mark, in the size and with the parts the user chose for
 * the list, and quiet once it has ended. Its quiet words stand below its title, above what happens now. The dots of its menu take the place of the note at its end under the pointer,
 * and stand beside it where there is no pointer.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    item: PanelItemData;
    size: PanelListSize;
    parts: PanelListPart[];
    selected?: boolean;
}>();

const NOTE_UNDER_MENU =
    "group-focus-within/item:opacity-0 group-hover/item:opacity-0 group-has-aria-expanded/item:opacity-0 pointer-coarse:opacity-100!";

const MARKED_HEIGHTS = { compact: undefined, normal: "h-13.5 py-0!", large: "h-16 py-0!" };
const THREE_LINE_HEIGHTS = { compact: undefined, normal: "h-17 py-0!", large: "h-20 py-0!" };
const SETTING_WIDTHS = { compact: 24, normal: 28, large: 32 };

// ----------[ Composables ]----------

const { shown } = useShownPaths();

// ----------[ Computed ]----------

const hasLine = computed(() => props.item.line !== null && props.parts.includes("line"));
const hasAside = computed(() => props.item.aside !== null);
const hasAsideLine = computed(() => hasAside.value && props.size !== "compact");
const hasMediumTitle = computed(() => (hasLine.value || props.item.mark !== null) && props.size !== "compact");
const hasNote = computed(() => props.item.note !== null || props.item.noteLine !== null);
const hasEnded = computed(() => props.item.group?.isFolded === true);
const shownSettings = computed(() => props.item.settings.filter(({ mark }) => props.parts.includes(mark)));
const settingsWidth = computed(() => `${shownSettings.value.length * SETTING_WIDTHS[props.size]}px`);

const noteWhileMenuShows = computed(() => {
    if (!props.item.contextMenu) return undefined;

    return [NOTE_UNDER_MENU, props.size !== "compact" && "pointer-coarse:mr-8"];
});

const settingsPlace = computed(() =>
    props.item.contextMenu && props.size !== "compact" ? "right-12 pointer-coarse:right-20" : "right-12",
);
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
                :class="item.mark && (hasAsideLine && hasLine ? THREE_LINE_HEIGHTS[size] : MARKED_HEIGHTS[size])"
                :selected="selected"
                :dim="hasEnded"
                :title="shown(item.label)"
            >
                <template v-if="item.mark || item.icon" #lead>
                    <template v-if="item.mark">
                        <PanelItemMark :mark="item.mark" :status="item.iconStatus" :size="size" />
                    </template>
                    <template v-else>
                        <PanelItemIcon :item="item" :size="size" :has-line="hasLine" />
                    </template>
                </template>
                <template #title>
                    <PanelItemTitle :item="item" :is-medium="hasMediumTitle" :has-aside="hasAside && !hasAsideLine" />
                </template>
                <template v-if="hasAsideLine" #subline>
                    <span class="block truncate" data-panel-item-aside>{{ item.aside }}</span>
                    <template v-if="hasLine">
                        <span class="block truncate text-meta text-text-4" data-panel-item-line>
                            {{ shown(item.line ?? "") }}
                        </span>
                    </template>
                </template>
                <template v-else-if="hasLine" #subline>{{ shown(item.line ?? "") }}</template>
                <template v-if="hasNote || item.contextMenu || shownSettings.length > 0" #trail>
                    <template v-if="shownSettings.length > 0">
                        <span class="-mr-1 flex-none" :style="{ width: settingsWidth }" />
                    </template>
                    <PanelItemNote :class="noteWhileMenuShows" :item="item" :size="size" :selected="selected" />
                </template>
            </ListItem>
        </component>
        <template v-if="shownSettings.length > 0">
            <div class="absolute top-1/2 z-1 flex -translate-y-1/2" :class="settingsPlace">
                <PanelItemSetting
                    v-for="setting in shownSettings"
                    :key="setting.title"
                    :size="size"
                    :setting="setting"
                    :subject="shown(item.label)"
                />
            </div>
        </template>
        <template v-if="item.contextMenu">
            <HoverItemMenu
                class="right-3"
                :class="{ 'pointer-coarse:hidden': size === 'compact' }"
                :mark="item.contextMenu.mark"
                :subject="shown(item.label)"
            />
        </template>
    </div>
</template>
