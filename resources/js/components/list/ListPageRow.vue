<script setup lang="ts">
import { Link } from "@inertiajs/vue3";
import ListRow from "@components/list/ListRow.vue";
import ListRowIcon from "@components/list/ListRowIcon.vue";
import type { ListPageRowData } from "@/generated/types/core";

/**
 * The list page's row: an item's icon with its mark, its label and the line under it, opening the item when it has an
 * address and drawn still when it has none. A page that
 * draws its own row uses it too and fills only the part it draws differently, so every row lines up the same.
 */
defineProps<{ item: ListPageRowData; selected: boolean }>();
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
        <ListRow variant="two" :opens="Boolean(item.href)" :static="!item.href" :selected="selected">
            <template v-if="item.icon || $slots.lead" #lead>
                <slot name="lead">
                    <ListRowIcon :name="item.icon!" :mark="item.mark" :mark-label="item.markLabel ?? undefined" />
                </slot>
            </template>
            <template #title
                ><slot name="title">{{ item.label }}</slot></template
            >
            <template #subline
                ><slot name="subline">{{ item.line }}</slot></template
            >
            <template v-if="$slots.trail" #trail><slot name="trail" /></template>
        </ListRow>
    </component>
</template>
