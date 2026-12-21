<script setup lang="ts">
import { Link } from "@inertiajs/vue3";
import { computed } from "vue";
import Chip from "@components/display/Chip.vue";
import HoverItemMenu from "@components/list/HoverItemMenu.vue";
import ListItem from "@components/list/ListItem.vue";
import PanelItemIcon from "@components/list/PanelItemIcon.vue";
import type { PanelItemData } from "@/generated/types/core";
import SettingMenu from "@components/reader/SettingMenu.vue";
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
    oneLine?: boolean;
}>();

const NOTE_UNDER_MENU =
    "group-focus-within/item:opacity-0 group-hover/item:opacity-0 group-has-aria-expanded/item:opacity-0 pointer-coarse:opacity-100!";

const SETTING_WIDTHS = { compact: 24, normal: 28, large: 32 };

// ----------[ Composables ]----------

const { shown } = useShownPaths();

// ----------[ Computed ]----------

const hasLine = computed(() => props.item.line !== null && props.parts.includes("line"));
const hasEnded = computed(() => props.item.group?.isFolded === true);

const shownSettings = computed(() =>
    props.item.settings.filter(({ mark }) => mark !== null && props.parts.includes(mark)),
);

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
                :selected="selected"
                :dim="hasEnded"
                :one-line="oneLine"
                :title="oneLine ? shown(item.label) : undefined"
            >
                <template v-if="item.icon" #lead>
                    <PanelItemIcon :item="item" :size="size" :has-line="hasLine || item.facts !== null" />
                </template>
                <template #title>
                    <template v-if="item.number !== null">
                        <span class="mr-1.5 text-text-4 tabular-nums" data-panel-item-number>#{{ item.number }}</span>
                    </template>
                    <span :class="{ 'font-medium': (hasLine || item.facts !== null) && size !== 'compact' }">{{ shown(item.label) }}</span>
                    <template v-if="item.badge">
                        <Chip class="ml-1.5 align-[1px]" variant="inverse" :title="item.badge.hint" data-item-badge>
                            {{ item.badge.label }}
                        </Chip>
                    </template>
                    <template v-if="item.iconStatusLabel">
                        <span class="sr-only">{{ item.iconStatusLabel }}</span>
                    </template>
                </template>
                <template v-if="hasLine" #subline>{{ shown(item.line ?? "") }}</template>
                <template v-if="item.facts" #extra>
                    <span class="block truncate text-meta text-text-3" :title="item.facts" data-panel-item-facts>
                        {{ item.facts }}
                    </span>
                </template>
                <template v-if="item.note || item.contextMenu || shownSettings.length > 0" #trail>
                    <template v-if="shownSettings.length > 0">
                        <span class="-mr-1 flex-none" :style="{ width: settingsWidth }" />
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
        <template v-if="shownSettings.length > 0">
            <div class="absolute top-1/2 z-1 flex -translate-y-1/2" :class="settingsPlace">
                <SettingMenu
                    v-for="setting in shownSettings"
                    :key="setting.title"
                    mark-only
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
