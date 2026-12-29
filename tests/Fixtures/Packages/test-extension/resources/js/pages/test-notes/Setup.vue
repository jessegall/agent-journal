<script setup lang="ts">
import ExtensionSetupStepPageLayout from "@layouts/ExtensionSetupStepPageLayout.vue";
import type { ExtensionSetupFrameData, SetupHeaderData, SetupStepLayoutData } from "@generated/types/core";

/**
 * A step of the extension's setup, drawn by the journal.
 */

// ----------[ Setup ]----------

defineProps<{
    header: SetupHeaderData;
    layout: SetupStepLayoutData;
    frame: ExtensionSetupFrameData;
}>();
</script>

<template>
    <ExtensionSetupStepPageLayout :header="header" :layout="layout" :frame="frame" />
</template>
