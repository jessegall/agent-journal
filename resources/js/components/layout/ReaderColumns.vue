<script setup lang="ts">
/**
 * A record's content across the whole width, and the height it is given: the main column, and a column of facts at its
 * right edge when there are facts. In a small container the facts stand above the main column. What goes in each
 * brings its own padding.
 */
</script>

<template>
    <div class="@container flex min-h-0 flex-col" data-reader-columns>
        <div
            class="flex min-h-0 flex-1 flex-col @3xl:grid"
            :class="$slots.facts ? '@3xl:grid-cols-[minmax(0,1fr)_288px]' : '@3xl:grid-cols-1'"
        >
            <div class="order-2 flex min-h-0 min-w-0 flex-1 flex-col @3xl:order-none" data-reader-main>
                <slot />
            </div>
            <template v-if="$slots.facts">
                <aside
                    class="order-1 flex min-w-0 flex-col border-b border-line @3xl:order-none @3xl:border-b-0 @3xl:border-l"
                    data-reader-facts
                >
                    <slot name="facts" />
                </aside>
            </template>
        </div>
    </div>
</template>
