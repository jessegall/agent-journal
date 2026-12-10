<script setup lang="ts">
import { Link } from "@inertiajs/vue3";

defineProps<{ href: string; only?: string[] }>();
</script>

<template>
    <Link :href="href" :only="only" preserve-scroll><slot /></Link>
</template>
