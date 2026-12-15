<script setup lang="ts">
import { router } from "@inertiajs/vue3";
import SetupStepPageLayout from "@/layouts/SetupStepPageLayout.vue";
import type { DoneSetupPage } from "@generated/types/core";

/**
 * The last step of the first account: a green check above the greeting, and the way on to a project.
 */

// ----------[ Setup ]----------

const props = defineProps<Required<DoneSetupPage>>();
</script>

<template>
    <SetupStepPageLayout
        :header="header"
        :layout="layout"
        @primary="router.visit(props.nextHref)"
    ></SetupStepPageLayout>
</template>
