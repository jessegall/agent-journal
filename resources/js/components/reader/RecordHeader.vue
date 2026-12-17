<script setup lang="ts">
import type { IconName } from "@components/icon/Icon.vue";
import IconTile from "@components/icon/IconTile.vue";
import RecordBack from "@components/reader/RecordBack.vue";
import RecordHeaderBar from "@components/reader/RecordHeaderBar.vue";
import RecordClose from "@components/reader/RecordClose.vue";
import { useRecordNavigation } from "@components/reader/recordNavigation";
import { computed } from "vue";

/**
 * The block at the top of a record page, as high on every page: the icon of its kind, its kind and number with up to
 * two facts, its title and the line under it, each on one line, then its actions and Close; in a small container the actions
 * go under the title. Once the page scrolls, or for a record that fills the page, it is one bar instead.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    title: string;
    meta?: string;
    icon?: IconName;
    abstract?: string;
    facts: readonly string[];
    isBar: boolean;
}>();

const SHOWN_FACTS = 2;

// ----------[ Composables ]----------

const navigation = useRecordNavigation();

// ----------[ Computed ]----------

const metaLine = computed(() => [props.meta, ...props.facts.slice(0, SHOWN_FACTS)].filter(Boolean).join(" · "));
</script>

<template>
    <template v-if="isBar">
        <RecordHeaderBar :title="title" :meta="meta" :icon="icon">
            <template v-if="$slots.actions" #actions><slot name="actions" /></template>
        </RecordHeaderBar>
    </template>
    <template v-else>
        <header
            class="flex flex-none flex-col gap-3 border-b border-line bg-bg-2 py-4.5 pr-4 pl-6 @2xl:flex-row @2xl:items-start @2xl:gap-3.5"
            data-record-header
        >
            <div class="flex min-w-0 flex-1 items-start gap-3.5">
                <RecordBack />
                <template v-if="icon">
                    <IconTile :icon="icon" size="lg" />
                </template>
                <div class="min-w-0 flex-1">
                    <div class="flex min-h-4 items-start gap-2">
                        <p class="min-w-0 flex-1 truncate text-badge text-text-3" data-reader-meta>{{ metaLine }}</p>
                        <RecordClose class="@2xl:hidden" is-alone />
                    </div>
                    <h2 class="mt-0.5 truncate text-reader font-semibold text-text">{{ title }}</h2>
                    <template v-if="abstract">
                        <p class="mt-1 truncate text-body text-text-2" data-reader-abstract>{{ abstract }}</p>
                    </template>
                </div>
            </div>
            <template v-if="$slots.actions || navigation.close">
                <div class="flex flex-none flex-wrap items-center gap-2" data-reader-actions>
                    <slot name="actions" />
                    <RecordClose class="@max-2xl:hidden" />
                </div>
            </template>
        </header>
    </template>
</template>
