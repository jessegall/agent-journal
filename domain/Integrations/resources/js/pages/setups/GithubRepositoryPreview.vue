<script setup lang="ts">
import { router } from "@inertiajs/vue3";
import FieldNote from "@components/form/FieldNote.vue";
import { usePageError } from "@shared/usePageError";
import SetupStepPageLayout from "@layouts/SetupStepPageLayout.vue";
import type { GithubRepositoryPreviewSetupPage } from "@generated/types/integrations";

/**
 * The preview of the chosen repository: its branch and commit, cloned when you confirm.
 */

// ----------[ Setup ]----------

const props = defineProps<Required<GithubRepositoryPreviewSetupPage>>();

// ----------[ Composables ]----------

const importError = usePageError("repository");

// ----------[ Methods ]----------

function confirm(): void {
    router.post(props.confirmHref, { ...props.preview }, { preserveState: true });
}
</script>

<template>
    <SetupStepPageLayout :header="header" :layout="layout" @primary="confirm">
        <template v-if="importError">
            <FieldNote tone="error" role="alert">{{ importError }}</FieldNote>
        </template>
    </SetupStepPageLayout>
</template>
