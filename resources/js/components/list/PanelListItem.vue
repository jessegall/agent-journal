<script setup lang="ts">
import { Link } from "@inertiajs/vue3";
import { computed } from "vue";
import HoverItemMenu from "@components/list/HoverItemMenu.vue";
import ListItem from "@components/list/ListItem.vue";
import PanelItemIcon from "@components/list/PanelItemIcon.vue";
import type { PanelItemData } from "@/generated/types/core";
import LevelMark from "@components/display/LevelMark.vue";
import SettingMenu from "@components/reader/SettingMenu.vue";
import { translate } from "@shared/translate";
import { useShownPaths } from "@shared/shownPath";
import type { PanelListPart, PanelListSize } from "@shared/usePanelListView";

/**
 * An item of a list in a panel, in the size and with the parts the user chose for the list, and quiet once it has ended. The dots of its menu take the place of the note at its end
 * under the pointer, and stand beside it where there is no pointer.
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

// ----------[ Composables ]----------

const { shown } = useShownPaths();

// ----------[ Computed ]----------

const hasLine = computed(() => props.item.line !== null && props.parts.includes("line"));
const hasPriority = computed(() => props.item.setting !== null && props.parts.includes("priority"));
const hasComplexity = computed(() => props.item.setting !== null && props.parts.includes("complexity"));
const hasEnded = computed(() => props.item.group?.isFolded === true);

const complexityTitle = computed(() =>
    props.item.complexity === null
        ? undefined
        : translate("core.frontend.list.panel_list_item.complexity", { complexity: props.item.complexity }),
);

const noteWhileMenuShows = computed(() => {
    if (!props.item.contextMenu) return undefined;

    return [NOTE_UNDER_MENU, props.size !== "compact" && "pointer-coarse:mr-8"];
});

const priorityPlace = computed(() =>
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
                :selected="selected"
                :dim="hasEnded"
            >
                <template v-if="item.icon" #lead>
                    <PanelItemIcon :item="item" :size="size" :has-line="hasLine" />
                </template>
                <template #title>
                    <span :class="{ 'font-medium': hasLine && size !== 'compact' }">{{ shown(item.label) }}</span>
                    <template v-if="item.iconStatusLabel">
                        <span class="sr-only">{{ item.iconStatusLabel }}</span>
                    </template>
                </template>
                <template v-if="hasLine" #subline>{{ shown(item.line ?? "") }}</template>
                <template v-if="item.note" #trail>
                    <template v-if="hasComplexity">
                        <span class="inline-flex flex-none" :title="complexityTitle" data-panel-item-complexity>
                            <LevelMark mark="complexity" :level="item.complexity" :is-large="size === 'large'" />
                        </span>
                    </template>
                    <template v-if="hasPriority">
                        <span class="flex-none" :class="size === 'large' ? 'w-7' : 'w-6'" />
                    </template>
                    <span
                        class="min-w-7 flex-none text-right text-text-4 tabular-nums"
                        :class="[size === 'large' ? 'text-body' : 'text-small', noteWhileMenuShows]"
                        data-panel-item-note
                    >
                        {{ item.note }}
                    </span>
                </template>
            </ListItem>
        </component>
        <template v-if="hasPriority && item.setting">
            <div class="absolute top-1/2 z-1 -translate-y-1/2" :class="priorityPlace">
                <SettingMenu mark-only :size="size" :setting="item.setting" :subject="shown(item.label)" />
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
