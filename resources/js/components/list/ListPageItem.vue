<script setup lang="ts">
import { Link } from "@inertiajs/vue3";
import ListItem from "@components/list/ListItem.vue";
import ListItemIcon from "@components/list/ListItemIcon.vue";
import ItemMenuButton from "@components/list/ItemMenuButton.vue";
import type { ListPageItemData } from "@/generated/types/core";

/**
 * The list page's row: an item's icon and mark, its label and line, opening the item when it has an address. A page
 * that draws its own row fills only what differs; a row with a context menu ends in the button that opens it.
 */
defineProps<{ item: ListPageItemData; selected: boolean }>();
</script>

<template>
    <component
        :is="item.href ? Link : 'div'"
        :href="item.href ?? undefined"
        class="block"
        preserve-scroll
        :data-list-page-row="item.key"
        :data-context-menu="item.contextMenu?.key"
        :data-context-type="item.contextMenu?.type"
        :data-context-id="item.contextMenu?.id"
    >
        <ListItem variant="two" :opens="Boolean(item.href)" :static="!item.href" :selected="selected">
            <template v-if="item.icon || $slots.lead" #lead>
                <slot name="lead">
                    <ListItemIcon :name="item.icon!" :mark="item.mark" :mark-label="item.markLabel ?? undefined" />
                </slot>
            </template>
            <template #title
                ><slot name="title">{{ item.label }}</slot></template
            >
            <template #subline
                ><slot name="subline">{{ item.line }}</slot></template
            >
            <template v-if="$slots.trail" #trail><slot name="trail" /></template>
            <template v-else-if="item.contextMenu" #trail><ItemMenuButton /></template>
        </ListItem>
    </component>
</template>
