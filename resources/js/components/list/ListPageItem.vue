<script setup lang="ts">
import { Link } from "@inertiajs/vue3";
import ItemMenuButton from "@components/list/ItemMenuButton.vue";
import ListItem from "@components/list/ListItem.vue";
import ListItemIcon from "@components/list/ListItemIcon.vue";
import { iconStatusOf } from "@components/icon/iconStatus";
import type { ListPageItemData } from "@/generated/types/core";

/**
 * The list page's row: an item's icon and mark, its label and line, opening the item when it has an address. A page
 * that draws its own row fills only what differs.
 */
withDefaults(defineProps<{ item: ListPageItemData; selected?: boolean }>(), { selected: false });
</script>

<template>
    <component
        :is="item.href ? Link : 'div'"
        :href="item.href ?? undefined"
        class="block"
        preserve-scroll
        :data-list-page-row="item.key"
        :data-context-menu="item.hasActions ? item.key : undefined"
    >
        <ListItem variant="two" :opens="Boolean(item.href)" :static="!item.href" :selected="selected">
            <template v-if="item.icon || $slots.lead" #lead>
                <slot name="lead">
                    <ListItemIcon
                        :name="item.icon!"
                        :mark="iconStatusOf(item.mark)"
                        :mark-label="item.markLabel ?? undefined"
                    />
                </slot>
            </template>
            <template #title
                ><slot name="title">{{ item.label }}</slot></template
            >
            <template #subline
                ><slot name="subline">{{ item.line }}</slot></template
            >
            <template v-if="$slots.trail || item.hasActions" #trail>
                <slot name="trail">
                    <ItemMenuButton />
                </slot>
            </template>
        </ListItem>
    </component>
</template>
