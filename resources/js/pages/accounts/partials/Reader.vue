<script setup lang="ts">
import ComponentView from '@/components/ComponentView/ComponentView.vue';
import type { AccountsPartialsReader } from '@/generated/types/accounts';

defineProps<{ node: AccountsPartialsReader }>();
</script>

<template>
    <ComponentView :node="node.body" />
</template>
