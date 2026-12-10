<script setup lang="ts">
import { router } from "@inertiajs/vue3";

function openPhase(phaseId: string): void {
    router.reload({ only: [`phaseTasks_${phaseId}`], data: { phaseTasks: [phaseId] } });
}
</script>

<template>
    <button type="button" @click="openPhase('7')">Open</button>
</template>
