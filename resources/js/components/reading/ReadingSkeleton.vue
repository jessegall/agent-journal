<script setup lang="ts">
import { translate } from "@shared/translate";

/**
 * What stands in while another page is read: the chapter it stands in, and bars where its title and text will come.
 */

// ----------[ Setup ]----------

defineProps<{
    chapter?: string;
}>();

const LINES = ["w-full", "w-24/25", "w-7/10"];
const LINES_BELOW = ["w-23/25", "w-full", "w-11/25"];
</script>

<template>
    <div class="shown-late max-w-[720px]" role="status" :aria-label="translate('core.frontend.reading.loading')">
        <template v-if="chapter">
            <p class="m-0 mb-2.5 text-body leading-5 font-medium text-text-2 max-[760px]:hidden">{{ chapter }}</p>
        </template>
        <div class="mb-6 h-7.5 w-29/50 rounded-[4px] bg-skel" />
        <div class="flex flex-col gap-3">
            <template v-for="line in LINES" :key="line">
                <div class="h-3 rounded-[4px] bg-skel" :class="line" />
            </template>
        </div>
        <div class="my-6 h-28 rounded-card bg-skel" />
        <div class="flex flex-col gap-3">
            <template v-for="line in LINES_BELOW" :key="line">
                <div class="h-3 rounded-[4px] bg-skel" :class="line" />
            </template>
        </div>
    </div>
</template>
