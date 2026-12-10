<script setup lang="ts">
import { Deferred, WhenVisible, router, useProp } from "@inertiajs/vue3";

const { value: seen } = useProp<string>("mysteryLive");

function refresh(): void {
    router.reload({ only: ["knownList", "mysteryReload"] });
}
</script>

<template>
    <Deferred data="knownList">
        <template #fallback>Loading</template>
        {{ seen }} {{ knownList }}
    </Deferred>
    <Deferred data="mysteryDeferred">
        <template #fallback>Loading</template>
    </Deferred>
    <WhenVisible :data="['knownList', 'mysteryVisible']">
        <template #fallback>Loading</template>
    </WhenVisible>
    <button type="button" @click="refresh">Refresh</button>
</template>
