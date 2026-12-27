<script setup lang="ts">
import { useForm } from "@inertiajs/vue3";
import { useId } from "vue";
import GhostButton from "@components/button/GhostButton.vue";
import PrimaryButton from "@components/button/PrimaryButton.vue";
import Field from "@components/form/Field.vue";
import StepButtons from "@components/layout/StepButtons.vue";
import { postToStep } from "@shared/nextStep";
import { translate } from "@shared/translate";
import { useDialog } from "@shared/useDialog";
import type { AddUserDialog } from "@/generated/types/core";

/**
 * The first step of adding someone: who they are.
 */

// ----------[ Setup ]----------

const props = defineProps<Pick<AddUserDialog, "addHref" | "linkStep">>();

defineOptions({
    inheritAttrs: false,
});

// ----------[ State ]----------

const form = useForm({
    firstName: "",
    lastName: "",
    email: "",
});

// ----------[ Composables ]----------

const FORM_ID = useId();
const { close } = useDialog();

// ----------[ Methods ]----------

function add(): void {
    postToStep(form, props.addHref, props.linkStep, { only: ["errors", "users"] });
}
</script>

<template>
    <form :id="FORM_ID" class="flex flex-col gap-4 px-4 py-4" data-add-user @submit.prevent="add">
        <p class="m-0 text-small text-text-3">{{ translate("core.frontend.users.add_line") }}</p>
        <div class="grid gap-4 sm:grid-cols-2">
            <Field
                v-model="form.firstName"
                :label="translate('core.frontend.users.first_name')"
                :error="form.errors.firstName"
                autocomplete="off"
            />
            <Field
                v-model="form.lastName"
                :label="translate('core.frontend.users.last_name')"
                :error="form.errors.lastName"
                autocomplete="off"
            />
        </div>
        <Field
            v-model="form.email"
            email
            :label="translate('core.frontend.users.email')"
            :error="form.errors.email"
            autocomplete="off"
        />
        <StepButtons>
            <GhostButton @click="close">{{ translate("core.frontend.words.cancel") }}</GhostButton>
            <PrimaryButton type="submit" :form="FORM_ID" :pending="form.processing">
                {{ translate("core.frontend.users.submit") }}
            </PrimaryButton>
        </StepButtons>
    </form>
</template>
