<script setup lang="ts">
import { computed } from "vue";
import { useHealth } from "@shared/health";
import { translate } from "@shared/translate";

/**
 * How many alerts there are on the journal's health, in red, and how many measures are near their limit, in a yellow
 * ring, beside the name of the page that shows them; nothing while all is fine.
 */

// ----------[ Composables ]----------

const health = useHealth();

// ----------[ Computed ]----------

const counts = computed(() => {
    const over = health.value?.alerts.length ?? 0;
    const near = health.value?.near.length ?? 0;

    const all = [
        {
            state: "over",
            count: over,
            label: translate("core.frontend.shell.health.over_count", { count: over }),
            tone: "bg-danger-fill text-on-danger",
        },
        {
            state: "near",
            count: near,
            label: translate("core.frontend.shell.health.near_count", { count: near }),
            tone: "text-tone-warn ring-1 ring-tone-warn ring-inset",
        },
    ];

    return all.filter(({ count }) => count > 0);
});
</script>

<template>
    <template v-for="{ state, count, label, tone } in counts" :key="state">
        <span
            class="h-4 min-w-4 flex-none rounded-full px-1 text-center text-[10px] leading-4 font-semibold tabular-nums"
            :class="tone"
            :data-health-count="state"
        >
            <span class="sr-only">{{ label }}</span>
            <span aria-hidden="true">{{ count }}</span>
        </span>
    </template>
</template>
