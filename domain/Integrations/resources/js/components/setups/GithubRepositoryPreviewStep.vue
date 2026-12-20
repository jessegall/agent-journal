<script setup lang="ts">
import type { NextStepData, SetupStepLayoutData } from "@generated/types/core";
import { postToStep } from "@shared/nextStep";
import { useForm } from "@inertiajs/vue3";
import FieldNote from "@components/form/FieldNote.vue";
import SetupStepBody from "@components/form/SetupStepBody.vue";
import type { RepositoryPreviewData } from "@generated/types/integrations";
import { usePageError } from "@shared/usePageError";

/**
 * The preview of the chosen repository, in the setup and in the add project dialog: its branch and commit, cloned when
 * you confirm.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    layout: SetupStepLayoutData;
    preview: RepositoryPreviewData;
    confirmHref: string;
    connectingStep: NextStepData;
}>();

defineOptions({
    inheritAttrs: false,
});

// ----------[ Composables ]----------

const importError = usePageError("repository");

// ----------[ Methods ]----------

function confirm(): void {
    postToStep(useForm<RepositoryPreviewData>({ ...props.preview }), props.confirmHref, props.connectingStep);
}
</script>

<template>
    <SetupStepBody :layout="layout" @primary="confirm">
        <template v-if="importError">
            <FieldNote tone="error" role="alert">{{ importError }}</FieldNote>
        </template>
    </SetupStepBody>
</template>
