<script setup lang="ts">
import { useForm } from "@inertiajs/vue3";
import SetupStepBody from "@components/form/SetupStepBody.vue";
import { choose } from "@generated/routes/setup/connect/github/account";
import type { SetupOptionData, SetupStepLayoutData } from "@generated/types/core";

/**
 * The step that chooses which GitHub account to take a repository from: a press on an account goes on to its
 * repositories.
 */

// ----------[ Setup ]----------

defineProps<{
    layout: SetupStepLayoutData;
}>();

defineOptions({
    inheritAttrs: false,
});

// ----------[ Methods ]----------

function chooseAccount(account: SetupOptionData): void {
    useForm({}).post(choose(account.choice).url, { only: ["errors"], preserveState: true, preserveScroll: true });
}
</script>

<template>
    <SetupStepBody :layout="layout" @option="chooseAccount" />
</template>
