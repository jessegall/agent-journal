<script setup lang="ts">
import { router, useProp } from "@inertiajs/vue3";

const { value: latestTest } = useProp<{ status: string }>("latestTest");

function refresh(): void {
    router.reload({ only: ["latestTest"] });
}
</script>

<template>
    <button type="button" @click="refresh">{{ latestTest.status }}</button>
</template>
