<script setup lang="ts">
import type { Face } from "./drawingShapes";

/**
 * The sides of one object in the drawing of an agent's room.
 */

// ----------[ Setup ]----------

defineProps<{
    faces: Face[];
}>();
</script>

<template>
    <polygon v-for="face in faces" :key="face.points" :points="face.points" :data-face="face.look" />
</template>
