<script setup lang="ts">
import { router } from '@inertiajs/vue3';
router.poll(1000);

const description = 'router.poll is a method';
// A local clock is fine.
setTimeout(() => router.reload({ only: ['notes'] }), 1000);
</script>
<template><p>{{ description }}</p></template>
