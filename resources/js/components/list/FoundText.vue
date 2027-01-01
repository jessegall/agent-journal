<script setup lang="ts">
import ActorAvatar from "@components/icon/ActorAvatar.vue";
import Icon, { type IconName } from "@components/icon/Icon.vue";
import HighlightedText from "@components/text/HighlightedText.vue";
import type { DriverMarkData } from "@generated/types/core";
import FoundTextHead from "./FoundTextHead.vue";

/**
 * A text a search found: who wrote it, where it stands and when, over the sentence with the words marked. One that
 * nobody wrote shows the icon of where it stands in place of the avatar.
 */

// ----------[ Setup ]----------

withDefaults(
    defineProps<{
        writer?: string | null;
        mark?: DriverMarkData | null;
        place?: string | null;
        placeIcon?: IconName | null;
        at?: string | null;
        sentence?: string | null;
        words?: string | readonly string[];
    }>(),
    {
        writer: null,
        mark: null,
        place: null,
        placeIcon: null,
        at: null,
        sentence: null,
        words: "",
    },
);
</script>

<template>
    <span class="flex w-full min-w-0 items-start gap-3">
        <span class="-mx-px flex size-4.5 flex-none items-center justify-center text-text-3">
            <template v-if="writer"><ActorAvatar :name="writer" :mark="mark" /></template>
            <template v-else-if="placeIcon"><Icon :name="placeIcon" :size="16" /></template>
        </span>
        <span class="min-w-0 flex-1">
            <FoundTextHead :writer="writer" :place="place" :place-icon="placeIcon" :at="at" />
            <template v-if="sentence">
                <span
                    class="mt-0.5 line-clamp-2 text-field leading-4.5 text-text-2 [overflow-wrap:anywhere] max-sm:line-clamp-3 max-sm:text-card max-sm:leading-5"
                    data-found-sentence
                >
                    <HighlightedText :text="sentence" :words="words" />
                </span>
            </template>
        </span>
    </span>
</template>
