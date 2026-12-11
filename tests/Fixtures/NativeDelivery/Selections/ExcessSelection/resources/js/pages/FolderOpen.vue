<script setup lang="ts">
import { router } from "@inertiajs/vue3";

defineProps<{ exportItems?: string[] }>();

function openFolders(): void {
    router.reload({ only: ["exportItems", "githubAccount", "latestImport"] });
}
</script>

<template>
    <button type="button" @click="openFolders">{{ exportItems }}</button>
</template>
