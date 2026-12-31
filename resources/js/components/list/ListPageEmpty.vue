<script setup lang="ts">
import { computed } from "vue";
import CallToAction from "@components/button/CallToAction.vue";
import EmptyState from "@components/feedback/EmptyState.vue";
import SeeExample from "@components/example/SeeExample.vue";
import WayCards from "@components/list/WayCards.vue";
import type { ListFrameData, PageActionData, WayData } from "@/generated/types/core";

/**
 * What a list page shows when it has nothing to list, with the ways to make the first record or else the page's first
 * action, and its note; on a page with nothing at all it stands alone in the middle of the page.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    notice: ListFrameData["empty"];
    action?: PageActionData;
    ways?: readonly WayData[];
    note?: ListFrameData["note"];
    exampleHref?: ListFrameData["exampleHref"];
    centred?: boolean;
}>();

// ----------[ Computed ]----------

const width = computed(() => ((props.ways?.length ?? 0) > 1 ? "w-full max-w-3xl" : "w-full max-w-sm"));
</script>

<template>
    <div :class="{ 'flex flex-1 items-center justify-center': centred }" data-list-page-empty-place>
        <EmptyState v-bind="notice" :class="width" data-list-page-empty>
            <template v-if="ways && ways.length > 0">
                <WayCards class="mt-4" :ways="ways" />
            </template>
            <template v-else-if="action">
                <CallToAction :action="action" />
            </template>
            <template v-if="exampleHref">
                <div class="mt-2 flex justify-center"><SeeExample :href="exampleHref" /></div>
            </template>
            <template v-if="note">
                <p class="mt-3 text-small text-text-3" data-list-page-note>{{ note }}</p>
            </template>
        </EmptyState>
    </div>
</template>
