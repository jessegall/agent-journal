<script setup lang="ts">
import { Link } from "@inertiajs/vue3";
import GroupLabel from "@components/list/GroupLabel.vue";
import { span } from "@shared/format";
import type { HealthRelatedData } from "@/generated/types/core";

/**
 * Other measures of the same alert under their heading, each with its value and how long it lasts, as a link to its own panel.
 */

// ----------[ Setup ]----------

defineProps<{
    label: string;
    measures: HealthRelatedData[];
    now: Date;
}>();
</script>

<template>
    <section>
        <GroupLabel class="mb-1.75 font-medium">{{ label }}</GroupLabel>
        <div class="grid grid-cols-3 gap-2">
            <template v-for="measure in measures" :key="measure.href">
                <Link
                    :href="measure.href"
                    preserve-scroll
                    class="min-h-11 rounded-field bg-chip px-2.5 py-1.25 text-small text-text-3 hover:text-text focus-visible:outline-2 focus-visible:outline-offset-1 focus-visible:outline-focus"
                    data-health-related
                >
                    <span class="block truncate">{{ measure.name }}</span>
                    <span class="flex items-baseline gap-1.5 tabular-nums">
                        <strong class="flex-none text-body font-medium text-text">{{ measure.value }}</strong>
                        <span class="truncate">{{ measure.since ? span(measure.since, now) : null }}</span>
                    </span>
                </Link>
            </template>
        </div>
    </section>
</template>
