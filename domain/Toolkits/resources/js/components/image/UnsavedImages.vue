<script setup lang="ts">
import LeaveQuestion from "@components/dialog/LeaveQuestion.vue";
import { useUnsavedImages } from "../../composables/useImageStack";
import { translate } from "@shared/translate";

/**
 * Asks before the pages of the toolkits are left while an image has changes that are not saved.
 */

// ----------[ Setup ]----------

const TOOLKITS = "/toolkits";

const QUESTION = {
    title: translate("toolkits.frontend.image.leave_title"),
    description: translate("toolkits.frontend.image.leave_line"),
};

// ----------[ Composables ]----------

const { hasUnsaved, forget } = useUnsavedImages();
</script>

<template>
    <LeaveQuestion :question="QUESTION" :is-unsaved="hasUnsaved" :within="TOOLKITS" @leave="forget" />
</template>
