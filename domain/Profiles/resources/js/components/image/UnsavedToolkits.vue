<script setup lang="ts">
import LeaveConfirmation from "@components/dialog/LeaveConfirmation.vue";
import { useUnsavedImages } from "@domain/toolkits/exports/useImageStack";
import { translate } from "@shared/translate";

/**
 * Warns before the profiles are left while the toolkits chosen for one are not saved.
 */

// ----------[ Setup ]----------

const PROFILES = "/profiles";

const QUESTION = {
    title: translate("toolkits.frontend.image.leave_title"),
    description: translate("toolkits.frontend.image.leave_line"),
};

// ----------[ Composables ]----------

const { hasUnsaved, forget } = useUnsavedImages();
</script>

<template>
    <LeaveConfirmation :prompt="QUESTION" :is-unsaved="hasUnsaved" :within="PROFILES" @leave="forget" />
</template>
