<script setup lang="ts">
import PageStep from "@components/reading/PageStep.vue";
import { translate } from "@shared/translate";
import type { ReadingLinkData } from "@/generated/types/core";

/**
 * The page before and the page after the one that is read, side by side.
 */

// ----------[ Setup ]----------

defineProps<{
    previous: ReadingLinkData | null;
    next: ReadingLinkData | null;
}>();
</script>

<template>
    <nav
        class="grid grid-cols-2 gap-3 max-[760px]:grid-cols-1"
        :aria-label="translate('core.frontend.reading.other_pages')"
        data-page-steps
    >
        <template v-if="previous">
            <PageStep :label="translate('core.frontend.reading.previous')" :page="previous" rel="prev" />
        </template>
        <template v-if="next">
            <PageStep
                :label="translate('core.frontend.reading.next')"
                :page="next"
                rel="next"
                class="col-start-2 text-right max-[760px]:col-start-1"
            />
        </template>
    </nav>
</template>
