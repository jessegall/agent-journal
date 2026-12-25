<script setup lang="ts">
import { computed } from "vue";
import BaseButton from "@components/button/BaseButton.vue";
import SecondaryButton from "@components/button/SecondaryButton.vue";
import HitGroupChips from "@components/reading/HitGroupChips.vue";
import ReadingState from "@components/reading/ReadingState.vue";
import SearchHit from "@components/reading/SearchHit.vue";
import type { ShownHitGroup } from "@/composables/useReadingHits";
import { translate } from "@shared/translate";
import type { ReadingHitGroupData } from "@/generated/types/core";

/**
 * What a search found, a few in each part, with the parts to choose from above them; or that it found nothing.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    id: string;
    groups: ReadingHitGroupData[];
    shownGroups: ShownHitGroup[];
    words: string;
    activeHref?: string;
}>();

const emit = defineEmits<{
    clear: [];
}>();

const openGroup = defineModel<string>("openGroup", { required: true });

// ----------[ Computed ]----------

const hasGroups = computed(() => props.groups.length > 1);
</script>

<template>
    <template v-if="shownGroups.length === 0">
        <ReadingState
            icon="search"
            :title="translate('core.frontend.reading.nothing_found')"
            :detail="`“${words.trim()}”`"
            class="mt-18"
        >
            <SecondaryButton @click="emit('clear')">{{ translate("core.frontend.reading.clear") }}</SecondaryButton>
        </ReadingState>
    </template>
    <template v-else>
        <div class="flex flex-col gap-6 max-[760px]:gap-7.5" data-search-hits>
            <template v-if="hasGroups">
                <HitGroupChips v-model="openGroup" :groups="groups" />
            </template>
            <div :id="id" role="listbox" :aria-label="translate('core.frontend.reading.found')">
                <template v-for="group in shownGroups" :key="group.label">
                    <div role="group" :aria-label="group.label" class="mb-7 flex flex-col max-[760px]:mb-8">
                        <template v-if="hasGroups">
                            <p class="m-0 mb-1 text-small leading-4 text-text-3">{{ group.label }}</p>
                        </template>
                        <template v-for="hit in group.hits" :key="hit.href">
                            <SearchHit
                                :id="`${id}-${hit.href}`"
                                :hit="hit"
                                :words="words"
                                :is-active="hit.href === activeHref"
                            />
                        </template>
                        <template v-if="group.moreCount > 0">
                            <BaseButton
                                class="mt-1 flex h-8 items-center self-start text-body text-text-2 hover:text-text focus-visible:outline-2 focus-visible:outline-focus max-[760px]:h-11 max-[760px]:text-[14px]"
                                @click="openGroup = group.label"
                            >
                                {{ translate("core.frontend.reading.more", { count: group.moreCount }) }}
                            </BaseButton>
                        </template>
                    </div>
                </template>
            </div>
        </div>
    </template>
</template>
