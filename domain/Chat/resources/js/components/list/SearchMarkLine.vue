<script setup lang="ts">
import { computed, ref } from "vue";
import BaseButton from "@components/button/BaseButton.vue";
import Icon from "@components/icon/Icon.vue";
import FoldRegion from "@components/layout/FoldRegion.vue";
import { translate } from "@shared/translate";
import type { ChatSearchData } from "@generated/types/chat";
import SearchPlace from "./SearchPlace.vue";
import { placesIn } from "./searchPlaces";

/**
 * One search in the chat, which opens to what it found: each message with its writer, time and words, and each other
 * record with its name and the line that holds the words.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    search: ChatSearchData;
    author: string;
}>();

const emit = defineEmits<{
    open: [];
}>();

// ----------[ State ]----------

const isOpen = ref(false);

// ----------[ Computed ]----------

const places = computed(() => placesIn(props.search));
const hasPlaces = computed(() => places.value.length > 0);
const olderCount = computed(() => (props.search.isOfMessages ? props.search.count - places.value.length : 0));

const count = computed(() => {
    const words = props.search.isOfMessages ? "chat.frontend.search.messages" : "chat.frontend.search.results";

    return translate(words, { count: props.search.count });
});
</script>

<template>
    <div class="w-full min-w-0 max-w-140" data-search-mark>
        <component
            :is="hasPlaces ? BaseButton : 'div'"
            class="flex min-h-6 w-full min-w-0 items-center gap-1.75 rounded-sm text-left text-badge text-text-3 focus-visible:outline-2 focus-visible:outline-focus pointer-coarse:min-h-9"
            :class="{ 'text-text-4': search.count === 0 }"
            :aria-expanded="hasPlaces ? isOpen : undefined"
            data-search-toggle
            @click="hasPlaces && (isOpen = !isOpen)"
        >
            <Icon name="search" :size="14" class="shrink-0" />
            <span class="max-w-[25%] shrink-0 truncate" :title="author">{{ author }}</span>
            <span :title="search.words" class="min-w-0 truncate text-text-2">{{ search.words }}</span>
            <span :title="search.place" class="max-w-[35%] min-w-0 shrink-[8] truncate">{{ search.place }}</span>
            <span class="ml-auto shrink-0 pl-1">{{ count }}</span>
            <template v-if="hasPlaces">
                <Icon :name="isOpen ? 'chevron-down' : 'chevron'" :size="12" />
            </template>
        </component>
        <FoldRegion :is-open="isOpen">
            <div
                class="mt-0.5 ml-1.5 flex max-h-72 flex-col gap-0.5 overflow-y-auto border-l border-line pl-2"
                data-search-places
            >
                <template v-for="(place, index) in places" :key="index">
                    <SearchPlace :place="place" :words="search.words" @open="emit('open')" />
                </template>
                <template v-if="olderCount > 0">
                    <span class="px-1.5 py-1 text-badge text-text-4" data-search-older>
                        {{ translate("chat.frontend.search.older", { count: olderCount }) }}
                    </span>
                </template>
            </div>
        </FoldRegion>
    </div>
</template>
