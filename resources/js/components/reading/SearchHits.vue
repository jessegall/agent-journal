<script setup lang="ts">
import { computed } from "vue";
import StateButton from "@components/button/StateButton.vue";
import HitGroupChips from "@components/reading/HitGroupChips.vue";
import ReadingState from "@components/reading/ReadingState.vue";
import SearchHitGroup from "@components/reading/SearchHitGroup.vue";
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
            class="mt-18 max-w-none! min-[761px]:pt-11"
        >
            <StateButton @click="emit('clear')">{{ translate("core.frontend.reading.clear") }}</StateButton>
        </ReadingState>
    </template>
    <template v-else>
        <div class="flex flex-col gap-6 max-[760px]:gap-7.5" data-search-hits>
            <template v-if="hasGroups">
                <HitGroupChips v-model="openGroup" :groups="groups" />
            </template>
            <div :id="id" role="listbox" :aria-label="translate('core.frontend.reading.found')">
                <template v-for="group in shownGroups" :key="group.label">
                    <SearchHitGroup
                        :list-id="id"
                        :group="group"
                        :words="words"
                        :has-label="hasGroups"
                        :active-href="activeHref"
                        @show-all="openGroup = group.label"
                    />
                </template>
            </div>
        </div>
    </template>
</template>
