<script setup lang="ts">
import { numberText } from "../../composables/findingNumbers";

/**
 * A block of a dashboard under its title, with how many entries it has.
 */

// ----------[ Setup ]----------

defineProps<{
    title?: string | null;
    count?: number;
}>();
</script>

<template>
    <section class="flex min-w-0 flex-col gap-2" data-dashboard-part>
        <template v-if="title">
            <h2 class="m-0 flex items-baseline gap-2 text-body font-semibold text-text">
                <span class="min-w-0 truncate">{{ title }}</span>
                <template v-if="count !== undefined">
                    <span class="font-normal text-text-3 tabular-nums">{{ numberText(count) }}</span>
                </template>
                <slot name="beside" />
            </h2>
        </template>
        <slot />
    </section>
</template>
