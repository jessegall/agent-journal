<script setup lang="ts">
import ComponentView from '@/components/ComponentView/ComponentView.vue';
import type { LoginShow as LoginShowNode } from '@/generated/types/login';

defineProps<{ node: LoginShowNode }>();
</script>

<template>
    <ComponentView :node="node.body" />
</template>
