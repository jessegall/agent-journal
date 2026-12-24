<script setup lang="ts">
import GroupLabel from "@components/list/GroupLabel.vue";
import type { HealthCauseData } from "@/generated/types/core";

/**
 * What a measure comes from under a heading, a line for each with what is known of it.
 */

// ----------[ Setup ]----------

defineProps<{
    label: string;
    causes: HealthCauseData[];
}>();

// ----------[ Methods ]----------

function factsOf(cause: HealthCauseData): string {
    return cause.facts.map((fact) => `${fact.label} ${fact.value}`).join(" · ");
}
</script>

<template>
    <section>
        <GroupLabel class="font-medium">{{ label }}</GroupLabel>
        <ul role="list">
            <template v-for="cause in causes" :key="cause.name">
                <li
                    class="flex min-h-10.5 items-center gap-2.5 border-b border-line py-1 text-body last:border-b-0"
                    data-health-further-cause
                >
                    <span class="min-w-0 flex-1">
                        <span class="block truncate text-text">{{ cause.name }}</span>
                        <span class="block truncate text-badge text-text-3">{{ factsOf(cause) }}</span>
                    </span>
                    <span class="text-text tabular-nums">{{ cause.value }}</span>
                </li>
            </template>
        </ul>
    </section>
</template>
