<script setup lang="ts">
import BackToList from "@components/layout/BackToList.vue";

/**
 * The frame of the domain pages: a top slot, then a list beside a reader that scrolls alone. In a small container they
 * stack, or only the one the page names shows, with a Back to the list. Without a reader, or with the list hidden, the
 * other takes the whole width.
 */

// ----------[ Setup ]----------

withDefaults(
    defineProps<{
        listWidth?: number;
        narrowShows?: "both" | "list" | "reader";
        back?: { href: string; label: string };
        readerWidth?: "standard" | "settings" | "unrestricted";
        listHidden?: boolean;
    }>(),
    {
        listWidth: 460,
        narrowShows: "both",
        back: undefined,
        readerWidth: "unrestricted",
        listHidden: false,
    },
);
</script>

<template>
    <div class="@container flex h-full min-h-0 flex-col">
        <slot name="top" />
        <div class="flex min-h-40 flex-1 flex-col @2xl:flex-row">
            <section
                v-if="!listHidden"
                scroll-region
                class="shrink-0 overflow-y-auto border-border @2xl:block @2xl:max-h-none @2xl:border-b-0"
                :class="{
                    'max-h-[45%] border-b': narrowShows === 'both' && $slots.reader,
                    hidden: narrowShows === 'reader',
                    '@max-2xl:flex-1': narrowShows === 'list',
                    '@2xl:w-(--list-width) @2xl:border-r': $slots.reader,
                    'flex-1': !$slots.reader,
                }"
                :style="{ '--list-width': `min(${listWidth}px, 50%)` }"
            >
                <slot name="list" />
            </section>
            <template v-if="$slots.reader">
                <section
                    scroll-region
                    class="relative flex min-w-0 flex-1 flex-col overflow-y-auto"
                    :class="{ '@max-2xl:hidden': narrowShows === 'list' }"
                >
                    <template v-if="back && narrowShows === 'reader' && !listHidden">
                        <BackToList :back="back" />
                    </template>
                    <div
                        class="mx-auto min-h-0 w-full flex-1"
                        :class="{
                            'max-w-190': readerWidth === 'standard',
                            'max-w-180': readerWidth === 'settings',
                        }"
                    >
                        <slot name="reader" />
                    </div>
                </section>
            </template>
        </div>
    </div>
</template>
