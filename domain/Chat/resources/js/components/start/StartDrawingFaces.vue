<script setup lang="ts">
import type { Face } from "@shared/blockDrawing";

/**
 * The sides of one object in the drawing of an agent's room.
 */

// ----------[ Setup ]----------

defineProps<{
    faces: Face[];
}>();
</script>

<template>
    <template v-for="face in faces" :key="face.points">
        <polygon :points="face.points" :data-face="face.look" />
    </template>
</template>
