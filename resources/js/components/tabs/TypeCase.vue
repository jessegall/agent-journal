<script setup lang="ts" generic="TType extends string, TItem extends { type: TType }">
/**
 * Renders the slot named after the type of an item, with the item as that type: an entry of the type "message" gets the
 * `message` slot, where its values are known.
 */

// ----------[ Setup ]----------

defineProps<{
    item: TItem & { type: TType };
}>();

defineSlots<{
    [Type in TType]?: (props: {
        item: Extract<
            TItem,
            {
                type: Type;
            }
        >;
    }) => unknown;
}>();
</script>

<template>
    <slot :name="item.type" :item="item as Extract<TItem, { type: string }>" />
</template>
