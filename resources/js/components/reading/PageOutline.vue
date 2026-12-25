<script setup lang="ts">
import { computed } from "vue";
import Icon from "@components/icon/Icon.vue";
import { useCurrentHeading } from "@/composables/useCurrentHeading";
import { translate } from "@shared/translate";
import type { OutlineEntryData } from "@/generated/types/core";

/**
 * The headings of the page that is read, or other places on it under a title of their own, beside it, along a line that lights up at the one being read.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    entries: OutlineEntryData[];
    title?: string;
}>();

// ----------[ Composables ]----------

const { current, goTo } = useCurrentHeading(() => outline.value);

// ----------[ Computed ]----------

const shownTitle = computed(() => props.title ?? translate("core.frontend.reading.on_this_page"));
const outline = computed(() => ({ title: shownTitle.value, entries: props.entries }));
</script>

<template>
    <nav :aria-label="shownTitle" class="text-body" data-page-outline>
        <p class="m-0 flex h-7 items-center gap-2 text-text-3">
            <Icon name="list" :size="13" />
            {{ shownTitle }}
        </p>
        <ol class="m-0 mt-1.5 ml-1.25 flex list-none flex-col border-l border-line">
            <template v-for="entry in entries" :key="entry.anchor">
                <li>
                    <a
                        class="-ml-px flex min-h-7.5 items-center border-l-2 border-transparent py-1 pl-2 leading-5 text-text-3 transition-colors duration-(--duration-hover) hover:text-text focus-visible:outline-2 focus-visible:outline-focus aria-[current=location]:border-text aria-[current=location]:text-text"
                        :aria-current="entry.anchor === current ? 'location' : undefined"
                        :href="`#${entry.anchor}`"
                        @click.prevent="goTo(entry.anchor)"
                    >
                        {{ entry.text }}
                    </a>
                </li>
            </template>
        </ol>
    </nav>
</template>
