<script setup lang="ts">
import { router, useForm } from "@inertiajs/vue3";
import Field from "@components/form/Field.vue";
import FieldPair from "@components/form/FieldPair.vue";
import SetupPageLayout from "@/layouts/SetupPageLayout.vue";
import { SLIDE_BACK_FLASH } from "@/layouts/setupSlide";
import { welcome } from "@/routes/account-setup";
import { save } from "@/routes/account-setup/name";
import type { AccountNamePage } from "@generated/types/core";

/**
 * The account's first step: the first and last name side by side; Continue keeps them and asks for the email.
 */
const props = defineProps<AccountNamePage>();

const form = useForm({ firstName: props.draft.firstName, lastName: props.draft.lastName });

function goBack(): void {
    router.visit(welcome().url, { flash: SLIDE_BACK_FLASH });
}
</script>

<template>
    <SetupPageLayout
        :header="header"
        :layout="layout"
        is-form
        :is-pending="form.processing"
        @back="goBack"
        @primary="form.post(save().url)"
    >
        <FieldPair>
            <Field
                v-model="form.firstName"
                :label="firstNameLabel"
                :error="form.errors.firstName"
                autocomplete="given-name"
                data-account-first-name
            />
            <Field v-model="form.lastName" :label="lastNameLabel" autocomplete="family-name" data-account-last-name />
        </FieldPair>
    </SetupPageLayout>
</template>
