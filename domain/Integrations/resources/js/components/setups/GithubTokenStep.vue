<script setup lang="ts">
import type { NextStepData, SetupStepLayoutData } from "@generated/types/core";
import { postToStep } from "@shared/nextStep";
import { useForm } from "@inertiajs/vue3";
import GhostButton from "@components/button/GhostButton.vue";
import Field from "@components/form/Field.vue";
import FieldNote from "@components/form/FieldNote.vue";
import SetupStepBody from "@components/form/SetupStepBody.vue";
import Icon from "@components/icon/Icon.vue";
import type { GithubTokenData } from "@generated/types/integrations";
import { provideSetupSubmission } from "@shared/setupSubmission";

/**
 * The personal access token form, in the setup and in the add project dialog: the name the connection goes by and its
 * token, with the page of GitHub that makes one for some repositories alone. Connect checks the token with GitHub and
 * goes on to the repositories.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    layout: SetupStepLayoutData;
    token: GithubTokenData;
    connectHref: string;
    repositoriesStep: NextStepData;
}>();

defineOptions({
    inheritAttrs: false,
});

// ----------[ State ]----------

const form = useForm({
    name: "",
    token: "",
}).dontRemember("token");

// ----------[ Lifecycle ]----------

provideSetupSubmission(() => ({
    isPending: form.processing,
    pendingLabel: props.token.connectingLabel,
    isDisabled: false,
}));

// ----------[ Methods ]----------

function connect(): void {
    postToStep(form, props.connectHref, props.repositoriesStep, { onFinish: () => form.reset("token") });
}
</script>

<template>
    <SetupStepBody :layout="layout" is-form @primary="connect">
        <Field
            v-model="form.name"
            :label="token.nameLabel"
            :hint="token.nameHint"
            :error="form.errors.name"
            data-github-token-name
        />
        <Field
            v-model="form.token"
            :label="token.tokenLabel"
            :hint="token.tokenHint"
            :error="form.errors.token"
            code
            secret
            data-github-token
        />
        <div class="flex flex-col items-start gap-1" data-limit-token>
            <GhostButton :href="token.limitHref" target="_blank">
                <Icon name="pop-out" :size="14" />
                {{ token.limitLabel }}
            </GhostButton>
            <FieldNote tone="hint">{{ token.limitHint }}</FieldNote>
        </div>
    </SetupStepBody>
</template>
