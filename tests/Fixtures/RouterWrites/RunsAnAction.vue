<script setup lang="ts">
import { usePageActions } from "@/composables/usePageActions";

const actions = usePageActions();
</script>

<template>
    <div @click="actions.run(action)" />
</template>
