<script setup lang="ts">
import Icon from "@components/icon/Icon.vue";

/**
 * The red mark a delivery strip shows for a message that did not reach its reader.
 */
</script>

<template>
    <span class="inline-flex items-center gap-1 font-medium text-danger"><Icon name="alert" :size="12" />Not delivered</span>
</template>
