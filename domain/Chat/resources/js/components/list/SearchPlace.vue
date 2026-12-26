<script setup lang="ts">
import { Link } from "@inertiajs/vue3";
import { computed } from "vue";
import BaseButton from "@components/button/BaseButton.vue";
import Icon from "@components/icon/Icon.vue";
import HighlightedText from "@components/text/HighlightedText.vue";
import { messageTime } from "@shared/format";
import type { FoundPlace } from "./searchPlaces";

/** One place a search found: who wrote the message and when, or the name of the record, with the words marked under it. */

// ----------[ Setup ]----------

const props = defineProps<{
    place: FoundPlace;
    words: string;
}>();

const emit = defineEmits<{
    open: [];
}>();

// ----------[ Computed ]----------

const isMessage = computed(() => props.place.at !== null);
const time = computed(() => (props.place.at === null ? null : messageTime(props.place.at, new Date())));
</script>

<template>
    <component
        :is="place.href ? Link : BaseButton"
        :href="place.href ?? undefined"
        class="flex w-full min-w-0 items-start gap-1.75 rounded-sm px-1.5 py-1 text-left text-badge text-text-3 hover:bg-hover focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-focus pointer-coarse:py-2"
        data-search-hit
        @click="!place.href && emit('open')"
    >
        <Icon :name="isMessage ? 'speech' : 'records'" :size="13" class="mt-0.5 shrink-0" />
        <span class="min-w-0 flex-1">
            <span class="flex min-w-0 items-baseline gap-1.75">
                <span :title="place.title" class="min-w-0 truncate text-text-2">
                    <HighlightedText :text="place.title" :words="isMessage ? '' : words" />
                </span>
                <template v-if="place.chat">
                    <span :title="place.chat" class="min-w-0 truncate text-text-4">{{ place.chat }}</span>
                </template>
                <template v-if="time">
                    <time :datetime="place.at ?? undefined" class="ml-auto shrink-0 pl-1 text-text-4">{{ time }}</time>
                </template>
            </span>
            <template v-if="place.line">
                <span class="line-clamp-2 [overflow-wrap:anywhere]" data-search-line>
                    <HighlightedText :text="place.line" :words="words" />
                </span>
            </template>
        </span>
    </component>
</template>
