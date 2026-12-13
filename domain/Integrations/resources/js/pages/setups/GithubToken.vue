<script setup lang="ts">
import { useForm } from "@inertiajs/vue3";
import Field from "@components/form/Field.vue";
import SetupStepPageLayout from "@layouts/SetupStepPageLayout.vue";
import type { GithubTokenSetupPage } from "@generated/types/integrations";

/**
 * The personal access token form: Connect checks the token with GitHub and goes on to the repositories.
 */

// ----------[ Setup ]----------

const props = defineProps<Required<GithubTokenSetupPage>>();

// ----------[ State ]----------

const form = useForm({
    token: "",
});

// ----------[ Methods ]----------

function connect(): void {
    form.post(props.connectHref, { preserveScroll: true });
}
</script>

<template>
    <SetupStepPageLayout
        :header="header"
        :layout="layout"
        is-form
        :is-pending="form.processing"
        :pending-label="connectingLabel"
        @primary="connect"
    >
        <Field
            v-model="form.token"
            :label="tokenLabel"
            :hint="tokenHint"
            :error="form.errors.token"
            code
            data-github-token
        />
    </SetupStepPageLayout>
</template>
