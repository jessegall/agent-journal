<script setup lang="ts">
import IconButton from "./IconButton.vue";
import type { IconName } from "./Icon.vue";
defineProps<{ label: string; icon: IconName }>();
</script>

<template>
    <IconButton :label="label" :icon="icon" class="cursor-grab active:cursor-grabbing" />
</template>
