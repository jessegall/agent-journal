<script setup lang="ts">
import OutcomeMark from "@components/feedback/OutcomeMark.vue";
import Icon from "@components/icon/Icon.vue";

/**
 * The large tick in the good tone above the title of a setup's last step.
 */
</script>

<template>
    <OutcomeMark tone="good" large data-finished-mark><Icon name="tick" :size="22" /></OutcomeMark>
</template>
