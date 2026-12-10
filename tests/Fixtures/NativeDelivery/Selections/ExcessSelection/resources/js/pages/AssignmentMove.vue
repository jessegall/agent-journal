<script setup lang="ts">
import { router } from "@inertiajs/vue3";

defineProps<{ assignedAgents?: string[]; otherAgents?: string[] }>();

function moved(): void {
    router.reload({ only: ["assignedAgents", "otherAgents"] });
}
</script>

<template>
    <button type="button" @click="moved">{{ assignedAgents }} {{ otherAgents }}</button>
</template>
