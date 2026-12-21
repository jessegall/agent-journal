<script setup lang="ts">
import { Link } from "@inertiajs/vue3";
import { computed } from "vue";
import HoverItemMenu from "@components/list/HoverItemMenu.vue";
import ListItem from "@components/list/ListItem.vue";
import PanelItemIcon from "@components/list/PanelItemIcon.vue";
import type { PanelItemData } from "@/generated/types/core";
import { isLargeItem } from "@shared/panelItems";
import LevelMark from "@components/display/LevelMark.vue";
import SettingMenu from "@components/reader/SettingMenu.vue";
import { translate } from "@shared/translate";
import { useShownPaths } from "@shared/shownPath";

/**
 * An item of a list in a panel, with a line under it from edge to edge: large with its second line while something goes
 * on with it, small without one, and quiet once it has ended. The dots of its menu take the place of the note at its end
 * under the pointer, and stand beside it where there is no pointer.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    item: PanelItemData;
    selected?: boolean;
}>();

// ----------[ Composables ]----------

const { shown } = useShownPaths();

// ----------[ Computed ]----------

const isLarge = computed(() => isLargeItem(props.item));
const hasEnded = computed(() => props.item.group?.isFolded === true);

const complexityTitle = computed(() =>
    props.item.complexity === null
        ? undefined
        : translate("core.frontend.list.panel_list_item.complexity", { complexity: props.item.complexity }),
);

const noteWhileMenuShows = computed(() =>
    props.item.contextMenu
        ? "group-focus-within/item:opacity-0 group-hover/item:opacity-0 group-has-aria-expanded/item:opacity-0 pointer-coarse:mr-8 pointer-coarse:opacity-100!"
        : undefined,
);
</script>

<template>
    <div class="group/item @container relative scroll-my-8" :data-panel-item="item.key">
        <component
            :is="item.href ? Link : 'div'"
            :href="item.href ?? undefined"
            class="group/link block outline-none"
            preserve-scroll
            preserve-state
            :data-context-menu="item.contextMenu?.mark"
        >
            <ListItem variant="panel" :opens="Boolean(item.href)" static :selected="selected" :dim="hasEnded">
                <template v-if="item.icon" #lead>
                    <PanelItemIcon :item="item" />
                </template>
                <template #title>
                    <span :class="{ 'font-medium': isLarge }">{{ shown(item.label) }}</span>
                    <template v-if="item.iconStatusLabel">
                        <span class="sr-only">{{ item.iconStatusLabel }}</span>
                    </template>
                </template>
                <template v-if="item.line" #subline>{{ shown(item.line) }}</template>
                <template v-if="item.note" #trail>
                    <template v-if="item.setting">
                        <span class="flex flex-none items-center gap-2 pr-9">
                            <span
                                class="hidden @[430px]:inline-flex"
                                :title="complexityTitle"
                                data-panel-item-complexity
                            >
                                <LevelMark mark="complexity" :level="item.complexity" />
                            </span>
                        </span>
                    </template>
                    <span
                        class="min-w-7 flex-none text-right text-small text-text-4 tabular-nums"
                        :class="noteWhileMenuShows"
                        data-panel-item-note
                    >
                        {{ item.note }}
                    </span>
                </template>
            </ListItem>
        </component>
        <template v-if="item.setting">
            <SettingMenu
                class="absolute top-1/2 right-12 z-1 -translate-y-1/2"
                mark-only
                :setting="item.setting"
                :subject="shown(item.label)"
            />
        </template>
        <template v-if="item.contextMenu">
            <HoverItemMenu class="right-3" :mark="item.contextMenu.mark" :subject="shown(item.label)" />
        </template>
    </div>
</template>
