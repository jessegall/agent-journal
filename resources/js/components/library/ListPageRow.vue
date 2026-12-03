<script setup lang="ts">
import { Link } from "@inertiajs/vue3";
import ListRow from "./ListRow.vue";
import ListRowIcon from "./ListRowIcon.vue";
import type { ListPageItem } from "./listPage";

/**
 * The list page's row: an item's icon with its mark, its label and the line under it, opening the item when it has an
 * address and drawn still when it has none. A page that
 * draws its own row uses it too and fills only the part it draws differently, so every row lines up the same.
 */
defineProps<{ item: ListPageItem; selected: boolean }>();
</script>

<template>
    <component :is="item.href ? Link : 'div'" :href="item.href" class="block" preserve-scroll
        :data-list-page-row="item.key">
        <ListRow variant="two" :opens="Boolean(item.href)" :static="!item.href" :selected="selected">
            <template v-if="item.icon || $slots.lead" #lead>
                <slot name="lead">
                    <ListRowIcon :name="item.icon!" :mark="item.mark" :mark-label="item.markLabel" />
                </slot>
            </template>
            <template #title><slot name="title">{{ item.label }}</slot></template>
            <template #subline><slot name="subline">{{ item.subline }}</slot></template>
            <template v-if="$slots.trail" #trail><slot name="trail" /></template>
        </ListRow>
    </component>
</template>
