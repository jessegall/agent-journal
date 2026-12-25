<script setup lang="ts">
import IconButton from "@components/button/IconButton.vue";
import BackButton from "@components/reading/BackButton.vue";
import ContentsList from "@components/reading/ContentsList.vue";
import type { PageBefore } from "@shared/pageBefore";
import { translate } from "@shared/translate";
import type { ReadingContentsData } from "@/generated/types/core";

/**
 * The contents beside a reading page, under the way back, the name of the whole and its search. It folds away for a reader
 * who wants the page alone.
 */

// ----------[ Setup ]----------

defineProps<{
    name: string;
    contents: ReadingContentsData;
    currentPath: string;
    backPage: PageBefore;
    counts?: Record<string, number> | null;
}>();

const emit = defineEmits<{
    fold: [];
}>();
</script>

<template>
    <aside
        class="flex w-72 flex-none flex-col border-r border-line bg-side max-[760px]:hidden"
        :aria-label="name"
        data-contents-sidebar
    >
        <header class="flex flex-none flex-col px-2.5 pt-2.5">
            <div class="flex items-center justify-between gap-2">
                <BackButton :page="backPage" />
                <IconButton
                    icon="sidebar-collapse"
                    :label="translate('core.frontend.reading.hide_contents')"
                    @click="emit('fold')"
                />
            </div>
            <p class="m-0 mt-5.25 mb-3.75 line-clamp-2 px-2 text-title leading-5.5 font-semibold text-text">
                {{ name }}
            </p>
            <slot name="search" />
        </header>
        <div class="min-h-0 flex-1 overflow-y-auto px-2.5 pt-2.5 pb-6">
            <ContentsList :contents="contents" :current-path="currentPath" :label="name" :counts="counts" />
        </div>
    </aside>
</template>
