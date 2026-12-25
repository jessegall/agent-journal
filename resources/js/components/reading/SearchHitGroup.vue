<script setup lang="ts">
import BaseButton from "@components/button/BaseButton.vue";
import SearchHit from "@components/reading/SearchHit.vue";
import type { ShownHitGroup } from "@/composables/useReadingHits";
import { translate } from "@shared/translate";

/**
 * What a search found in one part, under the name of the part, with the way to the rest of it.
 */

// ----------[ Setup ]----------

defineProps<{
    listId: string;
    group: ShownHitGroup;
    words: string;
    hasLabel: boolean;
    activeHref?: string;
}>();

const emit = defineEmits<{
    showAll: [];
}>();
</script>

<template>
    <div role="group" :aria-label="group.label" class="mb-7 flex flex-col max-[760px]:mb-8">
        <template v-if="hasLabel">
            <p class="m-0 mb-1 text-small leading-4 text-text-3">{{ group.label }}</p>
        </template>
        <template v-for="hit in group.hits" :key="hit.href">
            <SearchHit :id="`${listId}-${hit.href}`" :hit="hit" :words="words" :is-active="hit.href === activeHref" />
        </template>
        <template v-if="group.moreCount > 0">
            <BaseButton
                class="mt-1 flex h-8 items-center self-start text-body text-text-2 hover:text-text focus-visible:outline-2 focus-visible:outline-focus max-[760px]:h-11 max-[760px]:text-[14px]"
                @click="emit('showAll')"
            >
                {{ translate("core.frontend.reading.more", { count: group.moreCount }) }}
            </BaseButton>
        </template>
    </div>
</template>
