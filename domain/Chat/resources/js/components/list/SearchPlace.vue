<script setup lang="ts">
import { Link } from "@inertiajs/vue3";
import { computed } from "vue";
import BaseButton from "@components/button/BaseButton.vue";
import FoundText from "@components/list/FoundText.vue";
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
</script>

<template>
    <component
        :is="place.href ? Link : BaseButton"
        :href="place.href ?? undefined"
        class="flex w-full min-w-0 rounded-sm px-1.5 py-1 text-left hover:bg-hover focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-focus pointer-coarse:py-2"
        data-search-hit
        @click="!place.href && emit('open')"
    >
        <FoundText
            :writer="isMessage ? place.title : null"
            :place="isMessage ? place.chat : place.title"
            :place-icon="isMessage ? 'speech' : 'records'"
            :at="place.at"
            :sentence="place.line"
            :words="words"
        />
    </component>
</template>
