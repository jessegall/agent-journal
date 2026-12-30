<script setup lang="ts">
import { computed } from "vue";
import { Link } from "@inertiajs/vue3";
import HighlightedText from "@components/text/HighlightedText.vue";
import type { SystemCardData } from "@generated/types/artifacts";
import { inTheme } from "./drawingAddress";
import SystemFrame from "./SystemFrame.vue";

/**
 * A component as a card: its drawing in the chosen theme and its name, which opens it.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    card: SystemCardData;
    theme: string;
    search?: string;
}>();

// ----------[ Computed ]----------

const frame = computed(() => (props.card.frame === null ? null : inTheme(props.card.frame, props.theme)));
</script>

<template>
    <Link
        :href="card.href"
        class="group flex min-w-0 flex-col rounded-field focus-visible:outline-2 focus-visible:outline-focus"
        data-system-card
    >
        <span
            class="mb-2 flex h-42 items-center justify-center overflow-hidden rounded-field border border-line bg-bg group-hover:border-border-3 group-hover:bg-hover"
            :class="{ 'bg-bg-2 text-small text-text-3': frame === null }"
        >
            <template v-if="frame !== null"><SystemFrame :frame="frame" /></template>
            <template v-else>
                <span>{{ card.line }}</span>
            </template>
        </span>
        <span class="block font-medium">{{ card.name }}</span>
        <template v-if="search && card.summary">
            <span class="block text-small text-text-3">
                <HighlightedText :text="card.summary" :words="search" />
            </span>
        </template>
    </Link>
</template>
