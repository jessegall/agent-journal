<script setup lang="ts">
import { useForm } from "@inertiajs/vue3";
import FieldNote from "@components/form/FieldNote.vue";
import SetupStepBody from "@components/layout/SetupStepBody.vue";
import type { GithubSetupPage, RepositoryPreviewData } from "@generated/types/integrations";
import { usePageError } from "@shared/usePageError";

/**
 * The preview of the chosen repository, in the setup and in the add project dialog: its branch and commit, cloned when
 * you confirm.
 */

// ----------[ Types ]----------

type StepLayout = NonNullable<GithubSetupPage["layout"]>;

// ----------[ Setup ]----------

const props = defineProps<{
    layout: StepLayout;
    preview: RepositoryPreviewData;
    confirmHref: string;
    connectingHref: string;
}>();

defineOptions({
    inheritAttrs: false,
});

// ----------[ Composables ]----------

const importError = usePageError("repository");

// ----------[ Methods ]----------

function confirm(): void {
    useForm({ ...props.preview, next: props.connectingHref }).post(props.confirmHref, { preserveState: true });
}
</script>

<template>
    <div class="p-5">
        <SetupStepBody :layout="layout" @primary="confirm">
            <template v-if="importError">
                <FieldNote tone="error" role="alert">{{ importError }}</FieldNote>
            </template>
        </SetupStepBody>
    </div>
</template>
