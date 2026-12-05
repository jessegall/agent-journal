<script setup lang="ts">
import SetupStepPageLayout from "@/layouts/SetupStepPageLayout.vue";
import type { WelcomePage } from "@generated/types/setups";

/**
 * The welcome setup's first step: a greeting and the one way on.
 */
defineProps<WelcomePage>();
</script>

<template>
    <SetupStepPageLayout :cursor="cursor" :layout="layout" />
</template>
