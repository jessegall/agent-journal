<script setup lang="ts">
import { frameSections } from "@layouts/frameSections";

/**
 * The parts installed domains add to the frame around every page, such as windows that stay with you.
 */
</script>

<template>
    <template v-for="(section, index) in frameSections" :key="index"><component :is="section" /></template>
</template>
