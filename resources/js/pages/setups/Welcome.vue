<script setup lang="ts">
import SetupStepLayout from "@/layouts/SetupStepLayout.vue";
import type { WelcomePage } from "@generated/types/setups";

/**
 * The welcome setup's first step: a greeting and the one way on.
 */
defineProps<WelcomePage>();
</script>

<template>
    <SetupStepLayout :cursor="cursor" :layout="layout" />
</template>
