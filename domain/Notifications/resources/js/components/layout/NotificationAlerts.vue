<script setup lang="ts">
import HealthAlertItem from "@components/health/HealthAlertItem.vue";
import { useBellEntries } from "../../composables/useBellEntries";

/**
 * The open alerts on the journal's health, above the notifications, each leading to its measure; nothing without one.
 */

// ----------[ Composables ]----------

const { alerts } = useBellEntries();
</script>

<template>
    <template v-if="alerts.length > 0">
        <div class="border-b border-line" data-notification-alerts>
            <template v-for="alert in alerts" :key="alert.measure">
                <HealthAlertItem :alert="alert" state="over" />
            </template>
        </div>
    </template>
</template>
