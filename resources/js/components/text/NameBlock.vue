<script setup lang="ts">
import TruncatedText from "./TruncatedText.vue";

/**
 * The title and subline of a ListItem, one above the other and filling the room between the lead and the trail. The
 * title is one line that ends in an ellipsis, and --text-3 when dim. The subline is one line of --text-small --text-3
 * and is left out when the slot is.
 */

// ----------[ Setup ]----------

withDefaults(
    defineProps<{
        dim?: boolean;
        tight?: boolean;
        mono?: boolean;
    }>(),
    {
        dim: false,
    },
);
</script>

<template>
    <span class="flex min-w-0 flex-1 flex-col" :class="{ 'leading-[1.25]': tight }">
        <TruncatedText :class="[dim ? 'text-text-3' : 'text-text', tight && 'text-body']">
            <slot name="title" />
        </TruncatedText>
        <template v-if="$slots.subline">
            <TruncatedText class="text-text-3" :class="[tight ? 'text-badge' : 'text-small', mono && 'font-mono']">
                <slot name="subline" />
            </TruncatedText>
        </template>
        <slot name="extra" />
    </span>
</template>
