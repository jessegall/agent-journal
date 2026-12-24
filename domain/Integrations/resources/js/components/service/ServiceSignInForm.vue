<script setup lang="ts">
import ServiceForm from "./ServiceForm.vue";
import StepButtons from "@components/layout/StepButtons.vue";
import { useForm } from "@inertiajs/vue3";
import { computed } from "vue";
import GhostButton from "@components/button/GhostButton.vue";
import PrimaryButton from "@components/button/PrimaryButton.vue";
import SecondaryButton from "@components/button/SecondaryButton.vue";
import CopyableText from "@components/display/CopyableText.vue";
import Field from "@components/form/Field.vue";
import FieldNote from "@components/form/FieldNote.vue";
import Select from "@components/form/Select.vue";
import type { ServiceSignInFormData } from "@generated/types/integrations";

/**
 * Signs a service in: on its own page, or with the values of one of its ways. What is typed is never kept by the browser.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    signInForm: ServiceSignInFormData;
}>();

defineOptions({
    inheritAttrs: false,
});

// ----------[ State ]----------

const form = useForm({
    choice: props.signInForm.ways[0]?.key ?? "",
    values: {} as Record<string, string>,
}).dontRemember("values");

const page = useForm({
    client: "",
    secret: "",
    scopes: "",
}).dontRemember("secret");

// ----------[ Computed ]----------

const ways = computed(() => props.signInForm.ways.map((offered) => ({ value: offered.key, label: offered.label })));
const way = computed(() => props.signInForm.ways.find((offered) => offered.key === form.choice));
const isPageReady = computed(() => !props.signInForm.givenClient || page.client.trim() !== "");
const isFilled = computed(() => way.value?.fields.every((field) => form.values[field.name]) ?? false);

// ----------[ Methods ]----------

function store(): void {
    form.post(props.signInForm.storeHref, {
        only: ["errors"],
        preserveScroll: true,
        preserveState: true,
        onFinish: () => form.reset("values"),
    });
}

function skip(): void {
    form.transform(() => ({ choice: "", values: {} })).post(props.signInForm.storeHref, {
        only: ["errors"],
        preserveScroll: true,
        preserveState: true,
    });
}

function openPage(): void {
    page.post(props.signInForm.pageHref, {
        preserveState: true,
        onFinish: () => page.reset("secret"),
    });
}
</script>

<template>
    <ServiceForm class="p-4" data-service-sign-in-form @submit="store">
        <Field :model-value="signInForm.address" :label="signInForm.addressLabel" readonly />
        <template v-if="signInForm.givenClient">
            <Field v-slot="{ id }" :label="signInForm.givenClient.returnLabel">
                <CopyableText :id="id" :text="signInForm.givenClient.returnAddress" />
            </Field>
            <Field v-model="page.client" :label="signInForm.givenClient.clientLabel" data-given-client />
            <Field v-model="page.secret" :label="signInForm.givenClient.secretLabel" secret />
            <Field
                v-model="page.scopes"
                :label="signInForm.givenClient.scopesLabel"
                :hint="signInForm.givenClient.scopesHint"
            />
        </template>
        <template v-if="signInForm.pageLabel">
            <SecondaryButton
                class="self-start"
                :pending="page.processing"
                :disabled="!isPageReady"
                data-service-sign-in-page
                @click="openPage"
            >
                {{ signInForm.pageLabel }}
            </SecondaryButton>
        </template>
        <template v-if="signInForm.ways.length > 1">
            <Field v-slot="{ id }" :label="signInForm.wayLabel">
                <Select :id="id" v-model="form.choice" :options="ways" :aria-label="signInForm.wayLabel" />
            </Field>
        </template>
        <template v-for="field in way?.fields" :key="field.name">
            <Field
                v-model="form.values[field.name]"
                :label="field.label"
                :hint="field.isSecret ? signInForm.note : undefined"
                :secret="field.isSecret"
                @submit="store"
            />
        </template>
        <template v-if="form.errors.values">
            <FieldNote tone="error" role="alert">{{ form.errors.values }}</FieldNote>
        </template>
        <StepButtons class="ml-auto">
            <template v-if="signInForm.skipLabel">
                <GhostButton data-service-sign-in-skip @click="skip">{{ signInForm.skipLabel }}</GhostButton>
            </template>
            <PrimaryButton :pending="form.processing" :disabled="!isFilled" data-service-sign-in-submit @click="store">
                {{ signInForm.submit }}
            </PrimaryButton>
        </StepButtons>
    </ServiceForm>
</template>
