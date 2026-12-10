<script setup lang="ts">
import { router } from "@inertiajs/vue3";

defineProps<{ exportItems?: string[] }>();

function openFolders(): void {
    router.reload({ only: ["exportItems", "githubAccount", "latestImport"] });
}

function moved(): void {
    router.reload({ only: ["assignedAgents", "otherAgents"] });
}
</script>

<template>
    <button type="button" @click="openFolders">{{ exportItems }}</button>
    <button type="button" @click="moved">{{ assignedAgents }} {{ otherAgents }}</button>
</template>
