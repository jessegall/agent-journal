<script setup lang="ts">
import CodeChallenge from "@/pages/login/partials/CodeChallenge.vue";
import { backup } from "@/routes/two-factor";
import type { AppCodeChallengePage } from "@generated/types/core";

/**
 * Signing in asks for the authenticator app's six-digit code, with the way to a backup code instead.
 */
defineProps<AppCodeChallengePage>();
</script>

<template>
    <CodeChallenge
        :header="header"
        :layout="layout"
        :code-label="codeLabel"
        :switch-label="switchLabel"
        :refused-code="refusedCode"
        field="code"
        :switch-to="backup().url"
    />
</template>
