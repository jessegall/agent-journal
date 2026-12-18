<script setup lang="ts">
import { computed } from "vue";

/**
 * A record's content across the whole width, and the height it is given: the main column, and a column of facts at its
 * right edge when there are facts, of a fixed width or half the width. In a small container the facts stand above the
 * main column, or are left out where the page offers them another way. What goes in each brings its own padding.
 */

// ----------[ Setup ]----------

const props = withDefaults(
    defineProps<{
        sideWidth?: 288 | 320 | "half";
        isSideHiddenWhenNarrow?: boolean;
    }>(),
    {
        sideWidth: 288,
        isSideHiddenWhenNarrow: false,
    },
);

const COLUMNS = {
    288: "@3xl:grid-cols-[minmax(0,1fr)_288px]",
    320: "@3xl:grid-cols-[minmax(0,1fr)_320px]",
    half: "@3xl:grid-cols-2",
};

// ----------[ Computed ]----------

const side = computed(() =>
    props.isSideHiddenWhenNarrow
        ? "hidden min-h-0 @3xl:flex @3xl:border-l"
        : "order-1 border-b border-line @3xl:order-none @3xl:border-b-0 @3xl:border-l",
);
</script>

<template>
    <div class="@container flex min-h-0 flex-col" data-reader-columns>
        <div
            class="flex min-h-0 flex-1 flex-col @3xl:grid @3xl:grid-rows-[minmax(0,1fr)]"
            :class="$slots.facts ? COLUMNS[sideWidth] : '@3xl:grid-cols-1'"
        >
            <div class="order-2 flex min-h-0 min-w-0 flex-1 flex-col @3xl:order-none" data-reader-main>
                <slot />
            </div>
            <template v-if="$slots.facts">
                <aside class="flex min-w-0 flex-col border-line" :class="side" data-reader-facts>
                    <slot name="facts" />
                </aside>
            </template>
        </div>
    </div>
</template>
