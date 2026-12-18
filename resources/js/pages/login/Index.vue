<script setup lang="ts">
import { useForm, usePage } from "@inertiajs/vue3";
import { computed, nextTick, useTemplateRef } from "vue";
import NoteBox from "@components/feedback/NoteBox.vue";
import Field from "@components/form/Field.vue";
import Toggle from "@components/form/Toggle.vue";
import Icon from "@components/icon/Icon.vue";
import SetupStepPageLayout from "@/layouts/SetupStepPageLayout.vue";
import { store } from "@/routes/login";
import type { LoginPage } from "@generated/types/core";

/**
 * The sign-in page in the setup frame: email, password and Keep me signed in, started with the values the page gives
 * it. A sign-in that did not match keeps the email, empties the password and puts the cursor in it; too many tries keep
 * Sign in off; a setup opened once an account exists says so above the fields.
 */

// ----------[ Setup ]----------

const props = defineProps<Required<LoginPage>>();

const NOTE_FLASH_KEY = "signInNote";
const TRIES_FIELD = "tries";

// ----------[ State ]----------

const password = useTemplateRef<InstanceType<typeof Field>>("password");

const form = useForm({
    email: props.form.email ?? undefined,
    password: props.form.password ?? undefined,
    remember: props.form.shouldRemember,
});

// ----------[ Composables ]----------

const page = usePage();

// ----------[ Computed ]----------

const errors = computed<Record<string, string | undefined>>(() => form.errors);
const setupNote = computed(() => page.flash[NOTE_FLASH_KEY] as string | undefined);
const isWrong = computed(() => errors.value.email !== undefined);
const isThrottled = computed(() => errors.value[TRIES_FIELD] !== undefined);

// ----------[ Methods ]----------

function signIn(): void {
    form.post(store().url, {
        onError: () => {
            form.reset("password");
            void nextTick(() => password.value?.focus());
        },
    });
}
</script>

<template>
    <SetupStepPageLayout
        :header="header"
        :layout="layout"
        is-form
        :is-pending="form.processing"
        :pending-label="signingInLabel"
        :is-disabled="isThrottled"
        @primary="signIn"
    >
        <template v-if="setupNote && !isWrong && !isThrottled">
            <NoteBox data-sign-in-note>
                <template #leading><Icon name="info" :size="14" /></template>
                {{ setupNote }}
            </NoteBox>
        </template>
        <template v-if="isWrong">
            <NoteBox tone="danger" role="alert" data-sign-in-wrong>
                <template #leading><Icon name="alert" :size="14" /></template>
                {{ wrongNote }}
            </NoteBox>
        </template>
        <template v-if="isThrottled">
            <NoteBox tone="danger" role="alert" data-sign-in-throttled>
                <template #leading><Icon name="alert" :size="14" /></template>
                {{ throttledNote }}
            </NoteBox>
        </template>
        <div class="flex flex-col gap-3.5">
            <Field
                v-model="form.email"
                :label="emailLabel"
                :disabled="form.processing"
                email
                autocomplete="username"
                data-sign-in-email
            />
            <Field
                ref="password"
                v-model="form.password"
                :label="passwordLabel"
                :disabled="form.processing"
                secret
                autocomplete="current-password"
                data-sign-in-password
            />
            <label class="flex items-center gap-2.5 text-field text-text-2">
                <Toggle v-model="form.remember" :label="rememberLabel" :disabled="form.processing" />
                {{ rememberLabel }}
            </label>
        </div>
    </SetupStepPageLayout>
</template>
