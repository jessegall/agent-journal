<script setup lang="ts">
import { useForm } from "@inertiajs/vue3";
import Field from "@components/form/Field.vue";
import SetupStepBody from "@components/layout/SetupStepBody.vue";
import type { GithubSetupPage, GithubTokenData } from "@generated/types/integrations";
import { provideSetupSubmission } from "@shared/setupSubmission";

/**
 * The personal access token form, in the setup and in the add project dialog: Connect checks the token with GitHub and
 * goes on to the repositories.
 */

// ----------[ Types ]----------

type StepLayout = NonNullable<GithubSetupPage["layout"]>;

// ----------[ Setup ]----------

const props = defineProps<{
    layout: StepLayout;
    token: GithubTokenData;
    connectHref: string;
    repositoriesHref: string;
}>();

defineOptions({
    inheritAttrs: false,
});

// ----------[ State ]----------

const form = useForm({
    token: "",
    next: props.repositoriesHref,
}).dontRemember("token");

// ----------[ Lifecycle ]----------

provideSetupSubmission(() => ({
    isPending: form.processing,
    pendingLabel: props.token.connectingLabel,
    isDisabled: false,
}));

// ----------[ Methods ]----------

function connect(): void {
    form.post(props.connectHref, { preserveScroll: true, onFinish: () => form.reset("token") });
}
</script>

<template>
    <div class="p-5">
        <SetupStepBody :layout="layout" is-form @primary="connect">
            <Field
                v-model="form.token"
                :label="token.tokenLabel"
                :hint="token.tokenHint"
                :error="form.errors.token"
                code
                secret
                data-github-token
            />
        </SetupStepBody>
    </div>
</template>
