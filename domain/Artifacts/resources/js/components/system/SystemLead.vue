<script setup lang="ts">
import type { SystemOverviewData } from "@generated/types/artifacts";

/**
 * The first theme of a design system at large: its name, its tagline and a few lines in its colours.
 */

// ----------[ Setup ]----------

defineProps<{
    look: SystemOverviewData["looks"][number];
    name: SystemOverviewData["name"];
    tagline: SystemOverviewData["tagline"];
    samples: SystemOverviewData["samples"];
}>();
</script>

<template>
    <div
        class="flex min-h-105 flex-col px-5 py-7 @min-[720px]:px-9 @min-[720px]:py-11"
        :style="{ background: look.ground, color: look.ink }"
    >
        <span
            class="text-[60px] leading-none font-semibold tracking-tight break-words @min-[720px]:text-[92px]"
        >
            {{ name }}
        </span>
        <template v-if="tagline">
            <span class="mt-3 text-[17px] opacity-80">{{ tagline }}</span>
        </template>
        <div class="mt-auto grid gap-3 pt-8">
            <template v-for="sample in samples" :key="sample.name">
                <p
                    class="m-0 rounded-field px-4 py-3 text-[17px] font-medium"
                    :style="{ background: sample.ground, color: sample.ink }"
                >
                    {{ sample.name }}
                </p>
            </template>
        </div>
    </div>
</template>
