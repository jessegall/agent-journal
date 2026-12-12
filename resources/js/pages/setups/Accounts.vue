<script setup lang="ts">
import { useForm } from "@inertiajs/vue3";
import { computed } from "vue";
import Button from "@components/button/Button.vue";
import NoteBox from "@components/feedback/NoteBox.vue";
import Field from "@components/form/Field.vue";
import Icon from "@components/icon/Icon.vue";
import SetupStepPageLayout from "@/layouts/SetupStepPageLayout.vue";
import { store } from "@/routes/setup/accounts";
import type { AccountsSetupPage, SetupOptionData } from "@generated/types/core";

/**
 * The first setup's accounts step: a card picks Claude or Codex, the fields take a name and the pasted secret, and
 * Connect connects it; the accounts already connected show above, and Done goes on to the setup's last step.
 */
const props = defineProps<Required<AccountsSetupPage>>();

const form = useForm({ provider: "claude", label: "Claude", secret: "" });
const secretHint = computed(() => (form.provider === "claude" ? props.claudeSecretHint : props.codexSecretHint));

function chooseProvider(option: SetupOptionData): void {
    form.provider = option.choice;
    form.label = option.title;
}

function connect(): void {
    form.post(store().url, { preserveScroll: true, onSuccess: () => form.reset("secret") });
}
</script>

<template>
    <SetupStepPageLayout
        :header="header"
        :layout="layout"
        is-form
        :is-pending="form.processing"
        :pending-label="connectingLabel"
        @option="chooseProvider"
        @primary="connect"
    >
        <template v-if="accounts.length > 0">
            <NoteBox data-connected-accounts>
                <template #leading><Icon name="tick" :size="14" /></template>
                {{ connectedTitle }}: {{ accounts.map((account) => account.label).join(", ") }}
            </NoteBox>
        </template>
        <div class="flex flex-col gap-3.5">
            <Field v-model="form.label" :label="labelLabel" :hint="labelHint" :error="form.errors.label" />
            <Field v-model="form.secret" :label="secretLabel" :hint="secretHint" :error="form.errors.secret" code />
        </div>
        <template #actions>
            <Button :href="doneHref">{{ doneLabel }}</Button>
        </template>
    </SetupStepPageLayout>
</template>
