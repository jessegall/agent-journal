<script setup lang="ts">
import TypeLine from "@components/text/TypeLine.vue";
import { Link } from "@inertiajs/vue3";
import { computed } from "vue";
import PageActionButton from "@components/button/PageActionButton.vue";
import ItemMenuButton from "@components/list/ItemMenuButton.vue";
import ListItem from "@components/list/ListItem.vue";
import ListItemIcon from "@components/list/ListItemIcon.vue";
import UsageBar from "@components/feedback/UsageBar.vue";
import type { ListPageItemData } from "@/generated/types/core";

/**
 * The list page's row: an item's icon and mark, its label and its line, and the
 * actions it offers, opening the item when it has an address. A page that draws its own row fills only what differs.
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
                <template #title>
                    <slot name="title">{{ item.label }}</slot>
                </template>
                <template #subline>
                    <slot name="subline"><TypeLine :type="item.lineType" :text="item.line" /></slot>
                </template>
                <template v-if="item.usageBar" #extra>
                    <UsageBar class="mt-1.5" v-bind="item.usageBar" data-list-item-usage />
                </template>
                <template v-if="$slots.trail || offersActions" #trail>
                    <slot name="trail">
                        <PageActionButton
                            v-for="action in item.actions"
                            :key="action.label"
                            :action="action"
                            data-list-item-action
                        />
                    </slot>
                    <template v-if="item.contextMenu"><span class="size-7 shrink-0" aria-hidden="true" /></template>
                </template>
            </ListItem>
        </component>
        <template v-if="item.contextMenu">
            <span
                class="absolute top-1/2 right-2 -translate-y-1/2 opacity-0 group-focus-within/item:opacity-100 group-hover/item:opacity-100 has-aria-expanded:opacity-100 pointer-coarse:opacity-100"
                :class="{ 'opacity-100': selected }"
            >
                <ItemMenuButton :mark="item.contextMenu.mark" :subject="item.label" round />
            </span>
        </template>
    </div>
</template>
