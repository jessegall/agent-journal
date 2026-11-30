<script setup lang="ts">
import type { Notice } from '@/generated/types/core';

defineProps<{ node: Notice }>();
</script>

<template>
    <p :role="node.tone === 'error' ? 'alert' : 'status'" class="text-text-3">{{ node.title }}</p>
</template>
