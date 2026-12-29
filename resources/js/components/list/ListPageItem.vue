<script setup lang="ts">
import { Link } from "@inertiajs/vue3";
import { computed } from "vue";
import HoverItemMenu from "@components/list/HoverItemMenu.vue";
import ListItem from "@components/list/ListItem.vue";
import ListItemActions from "@components/list/ListItemActions.vue";
import ListItemIcon from "@components/list/ListItemIcon.vue";
import ListPageItemLine from "@components/list/ListPageItemLine.vue";
import ListPageItemTitle from "@components/list/ListPageItemTitle.vue";
import DriverIcon from "@components/icon/DriverIcon.vue";
import type { ListPageItemData } from "@/generated/types/core";

/**
 * The list page's row: an item's icon and mark, its label and its line, and the actions it offers. It is one link to the
 * item when it has an address. A page that draws its own row fills only what differs, such as one button before the dots of the menu.
 */

// ----------[ Setup ]----------

const props = withDefaults(
    defineProps<{
        item: ListPageItemData;
        selected?: boolean;
        dim?: boolean;
    }>(),
    {
        selected: false,
        dim: false,
    },
);

// ----------[ Computed ]----------

const offersActions = computed(() => props.item.contextMenu !== null || props.item.actions.length > 0);
</script>

<template>
    <div class="group/item relative" :class="{ 'font-semibold': item.isUnread }">
        <component
            :is="item.href ? Link : 'div'"
            :href="item.href ?? undefined"
            class="block rounded-field outline-none focus-visible:ring-2 focus-visible:ring-focus focus-visible:ring-inset"
            preserve-scroll
            :aria-current="selected ? 'true' : undefined"
            :data-list-page-row="item.key"
            :data-context-menu="item.contextMenu?.mark"
        >
            <ListItem
                variant="two"
                :opens="Boolean(item.href)"
                static
                :selected="selected"
                :dim="dim"
                :has-menu="item.contextMenu !== null"
                :has-hover-menu="item.contextMenu !== null && item.sharedWith !== null"
                :has-button="Boolean($slots.button)"
                :data-context-menu="item.contextMenu?.mark"
            >
                <template v-if="item.icon || $slots.lead" #lead>
                    <slot name="lead">
                        <ListItemIcon
                            :name="item.icon!"
                            :image="item.image"
                            :state="item.iconStatus"
                            :state-label="item.iconStatusLabel ?? undefined"
                        >
                            <template v-if="item.driverMark" #default>
                                <DriverIcon :mark="item.driverMark" :size="16" />
                            </template>
                        </ListItemIcon>
                    </slot>
                </template>
                <template #title>
                    <slot name="title"><ListPageItemTitle :item="item" /></slot>
                </template>
                <template #subline>
                    <slot name="subline">
                        <ListPageItemLine :item="item" />
                    </slot>
                </template>
                <template v-if="$slots.trail || offersActions" #trail>
                    <slot name="trail">
                        <ListItemActions :actions="item.actions" />
                    </slot>
                </template>
            </ListItem>
        </component>
        <template v-if="$slots.button">
            <span class="absolute top-1/2 right-10 -translate-y-1/2 pointer-coarse:right-13">
                <slot name="button" />
            </span>
        </template>
        <template v-if="item.contextMenu">
            <HoverItemMenu
                class="right-2"
                :class="{ 'opacity-100': selected && item.sharedWith === null }"
                :mark="item.contextMenu.mark"
                :subject="item.label"
            />
        </template>
    </div>
</template>
