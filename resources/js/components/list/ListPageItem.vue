<script setup lang="ts">
import TypeLine from "@components/text/TypeLine.vue";
import { Link } from "@inertiajs/vue3";
import { computed } from "vue";
import ItemMenuButton from "@components/list/ItemMenuButton.vue";
import ListItem from "@components/list/ListItem.vue";
import ListItemActions from "@components/list/ListItemActions.vue";
import ListItemIcon from "@components/list/ListItemIcon.vue";
import type { ListPageItemData } from "@/generated/types/core";

/**
 * The list page's row: an item's icon and mark, its label and its line, and the actions it offers, opening the item when
 * it has an address. A page that draws its own row fills only what differs, such as one button before the dots of the menu.
 */

// ----------[ Setup ]----------

const props = withDefaults(
    defineProps<{
        item: ListPageItemData;
        selected?: boolean;
    }>(),
    {
        selected: false,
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
            class="block"
            preserve-scroll
            :data-list-page-row="item.key"
            :data-context-menu="item.contextMenu?.mark"
        >
            <ListItem
                variant="two"
                :opens="Boolean(item.href)"
                :static="!item.href"
                :selected="selected"
                :has-menu="item.contextMenu !== null"
                :has-button="Boolean($slots.button)"
                :data-context-menu="item.contextMenu?.mark"
            >
                <template v-if="item.icon || $slots.lead" #lead>
                    <slot name="lead">
                        <ListItemIcon
                            :name="item.icon!"
                            :state="item.iconStatus"
                            :state-label="item.iconStatusLabel ?? undefined"
                        />
                    </slot>
                </template>
                <template #title>{{ item.label }}</template>
                <template #subline>
                    <slot name="subline"><TypeLine :type="item.lineType" :text="item.line" /></slot>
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
            <span
                class="absolute top-1/2 right-2 -translate-y-1/2 opacity-0 group-focus-within/item:opacity-100 group-hover/item:opacity-100 has-aria-expanded:opacity-100 pointer-coarse:opacity-100"
                :class="{ 'opacity-100': selected }"
            >
                <ItemMenuButton :mark="item.contextMenu.mark" :subject="item.label" />
            </span>
        </template>
    </div>
</template>
