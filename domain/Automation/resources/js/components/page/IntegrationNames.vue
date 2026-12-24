<script setup lang="ts">
import type { AutomationIntegrationData, ServiceState } from "@generated/types/automation";

/**
 * The names of the integrations an automation uses on one line, each with how it stands when a run cannot start with it.
 */

// ----------[ Setup ]----------

defineProps<{
    integrations: AutomationIntegrationData[];
}>();

const WORKING: ReadonlySet<ServiceState> = new Set(["connected", "no_answer"]);
</script>

<template>
    <span>
        <template v-for="({ key, name, state, stateLabel }, index) in integrations" :key="key">
            <span class="whitespace-pre-wrap" v-text="index === 0 ? name : `, ${name}`" />
            <template v-if="!WORKING.has(state)">
                <span class="whitespace-pre-wrap text-tone-warn" v-text="` · ${stateLabel}`" />
            </template>
        </template>
    </span>
</template>
