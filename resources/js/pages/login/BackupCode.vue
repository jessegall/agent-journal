<script setup lang="ts">
import CodeChallenge from "@/pages/login/partials/CodeChallenge.vue";
import { login } from "@/routes/two-factor";
import type { BackupCodeChallengePage } from "@generated/types/core";

/**
 * Signing in with a backup code in place of the app's code, with the way back to the app.
 */
defineProps<BackupCodeChallengePage>();
</script>

<template>
    <CodeChallenge
        :header="header"
        :layout="layout"
        :code-label="codeLabel"
        :switch-label="switchLabel"
        :refused-code="refusedCode"
        field="recovery_code"
        :switch-to="login().url"
    />
</template>
