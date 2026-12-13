<script setup lang="ts">
import { Link } from "@inertiajs/vue3";
import { computed } from "vue";
import PageActionButton from "@components/button/PageActionButton.vue";
import ItemMenuButton from "@components/list/ItemMenuButton.vue";
import ListItem from "@components/list/ListItem.vue";
import ListItemIcon from "@components/list/ListItemIcon.vue";
import { iconStatusOf } from "@components/icon/iconStatus";
import type { ListPageItemData } from "@/generated/types/core";

/**
 * The list page's row: an item's icon and mark, its label and line, and the actions it offers, opening the item when it
 * has an address. A page that draws its own row fills only what differs.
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
    <component
        :is="item.href ? Link : 'div'"
        :href="item.href ?? undefined"
        class="block"
        preserve-scroll
        :data-list-page-row="item.key"
        :data-context-menu="item.contextMenu ?? undefined"
    >
        <ListItem
            variant="two"
            :opens="Boolean(item.href)"
            :static="!item.href"
            :selected="selected"
            :data-context-menu="item.contextMenu ?? undefined"
        >
            <template v-if="item.icon || $slots.lead" #lead>
                <slot name="lead">
                    <ListItemIcon
                        :name="item.icon!"
                        :mark="iconStatusOf(item.mark)"
                        :mark-label="item.markLabel ?? undefined"
                    />
                </slot>
            </template>
            <template #title>
                <slot name="title">{{ item.label }}</slot>
            </template>
            <template #subline>
                <slot name="subline">{{ item.line }}</slot>
            </template>
            <template v-if="$slots.trail || offersActions" #trail>
                <slot name="trail">
                    <template v-for="action in item.actions" :key="action.label">
                        <PageActionButton :action="action" data-list-item-action />
                    </template>
                    <template v-if="item.contextMenu"><ItemMenuButton /></template>
                </slot>
            </template>
        </ListItem>
    </component>
</template>
