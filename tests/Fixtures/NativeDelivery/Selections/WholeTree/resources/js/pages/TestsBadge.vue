<script setup lang="ts">
import { router, useProp } from "@inertiajs/vue3";

const { value: tests } = useProp<{ latest: { status: string } }>("tests");

function refresh(): void {
    router.reload({ only: ["tests"] });
}
</script>

<template>
    <button type="button" @click="refresh">{{ tests.latest.status }}</button>
</template>
