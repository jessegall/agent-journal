<script setup lang="ts">
import Button from "@components/button/Button.vue";
import type { useKeyedForm } from "@/framework/keyedPost";

/**
 * Check result on the form whose write lost its answer: it reads the write's receipt and settles the same intent.
 */
defineProps<{ action: ReturnType<typeof useKeyedForm> }>();
</script>

<template>
    <template v-if="action.uncertain.value">
        <Button :disabled="action.checkingReceipt.value" @click="action.retry()">Check result</Button>
    </template>
</template>
