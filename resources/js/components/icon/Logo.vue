<script setup lang="ts">
import { computed } from "vue";
import { useAppContext } from "@/framework/appContext";
import { useHealth } from "@shared/health";

/**
 * The mark of the journal: a square with the first letter of its name. A dot at its corner is yellow while a measure of
 * its health is near its limit, and red while one is over it.
 */

// ----------[ Composables ]----------

const { installation } = useAppContext();
const health = useHealth();

// ----------[ Computed ]----------

const letter = computed(() => installation.value.name.trim().charAt(0).toUpperCase());

const healthState = computed(() => {
    if (health.value === null) return null;
    if (health.value.alerts.length > 0) return "over";

    return health.value.near.length > 0 ? "near" : null;
});
</script>

<template>
    <span
        aria-hidden="true"
        class="relative inline-grid size-5 flex-none place-items-center rounded-control bg-brand text-meta leading-none font-bold text-on-brand max-[760px]:size-6 max-[760px]:text-small"
    >
        {{ letter }}
        <template v-if="healthState">
            <span
                class="absolute -top-[5px] -right-[5px] size-[13px] rounded-full border-2 border-side max-[760px]:border-raised"
                :class="healthState === 'over' ? 'bg-danger-fill' : 'bg-tone-warn'"
                :data-health-dot="healthState"
            />
        </template>
    </span>
</template>
