<script setup lang="ts">
/**
 * The frame of the domain pages: a list in a column of its own, with its header above it and its pager under it, beside
 * a reader that scrolls alone. In a small container only the one the page names shows, or both, one under the other.
 * Without a reader, or with the list hidden, the other takes the whole width.
 */

// ----------[ Setup ]----------

withDefaults(
    defineProps<{
        narrowShows?: "both" | "list" | "reader";
        listHidden?: boolean;
    }>(),
    {
        narrowShows: "both",
        listHidden: false,
    },
);

const LIST_WIDTH = 460;
</script>

<template>
    <div class="@container/page flex h-full min-h-0 flex-col">
        <slot name="phone-tabs" />
        <div class="flex min-h-40 flex-1 flex-col @2xl:flex-row">
            <template v-if="!listHidden">
                <section
                    data-list-pane
                    class="min-h-0 shrink-0 flex-col border-border @2xl:flex @2xl:max-h-none @2xl:border-b-0"
                    :class="{
                        'flex max-h-[45%] border-b': narrowShows === 'both' && $slots.reader,
                        hidden: narrowShows === 'reader',
                        'flex @max-2xl:flex-1': narrowShows === 'list',
                        '@2xl:w-(--list-width) @2xl:border-r': $slots.reader,
                        'flex flex-1': !$slots.reader,
                    }"
                    :style="{ '--list-width': `min(${LIST_WIDTH}px, 50%)` }"
                >
                    <slot name="header" />
                    <div scroll-region class="min-h-0 flex-1 overflow-y-auto">
                        <slot name="list" />
                    </div>
                    <slot name="footer" />
                </section>
            </template>
            <template v-if="$slots.reader">
                <section
                    scroll-region
                    class="relative flex min-w-0 flex-1 flex-col overflow-y-auto"
                    :class="{ '@max-2xl:hidden': narrowShows === 'list' }"
                >
                    <slot name="reader" />
                </section>
            </template>
        </div>
    </div>
</template>
