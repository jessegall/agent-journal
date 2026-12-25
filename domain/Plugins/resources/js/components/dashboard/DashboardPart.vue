<script setup lang="ts">
import { numberText } from "../../composables/findingNumbers";

/**
 * A block of a dashboard under its title, with how many entries it has, and what acts on it at the end.
 */

// ----------[ Setup ]----------

defineProps<{
    title?: string | null;
    count?: number;
}>();
</script>

<template>
    <section class="flex min-w-0 flex-col gap-2" data-dashboard-part>
        <div class="flex min-w-0 items-center justify-between gap-3 empty:hidden">
            <template v-if="title">
                <h2 class="m-0 flex min-w-0 items-baseline gap-2 text-body font-semibold text-text">
                    <span class="min-w-0 truncate">{{ title }}</span>
                    <template v-if="count !== undefined">
                        <span class="font-normal text-text-3 tabular-nums">{{ numberText(count) }}</span>
                    </template>
                    <slot name="beside" />
                </h2>
            </template>
            <slot name="end" />
        </div>
        <slot />
    </section>
</template>
