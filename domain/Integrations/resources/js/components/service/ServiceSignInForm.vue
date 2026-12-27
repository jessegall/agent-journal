<script setup lang="ts">
import ReplacedText from "./ReplacedText.vue";
import ServiceForm from "./ServiceForm.vue";
import StepButtons from "@components/layout/StepButtons.vue";
import { useForm } from "@inertiajs/vue3";
import { computed, ref } from "vue";
import GhostButton from "@components/button/GhostButton.vue";
import PrimaryButton from "@components/button/PrimaryButton.vue";
import SecondaryButton from "@components/button/SecondaryButton.vue";
import CopyableText from "@components/display/CopyableText.vue";
import Field from "@components/form/Field.vue";
import KeyField from "@components/form/KeyField.vue";
import Select from "@components/form/Select.vue";
import { translate } from "@shared/translate";
import { useDialog } from "@shared/useDialog";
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

const savedKeys = ref<Record<string, { name: string; token: string } | null>>({});

const form = useForm({
    choice: props.signInForm.ways[0]?.key ?? "",
    values: {} as Record<string, string>,
}).dontRemember("values");

const page = useForm({
    client: "",
    secret: "",
    scopes: "",
}).dontRemember("secret");

const refusal = useForm({});

// ----------[ Composables ]----------

const { close } = useDialog();

// ----------[ Computed ]----------

const ways = computed(() =>
    props.signInForm.ways.map((offered) => ({
        value: offered.key,
        label: offered.label,
    })),
);

const way = computed(() => props.signInForm.ways.find((offered) => offered.key === form.choice));
const isPageReady = computed(() => !props.signInForm.givenClient || page.client.trim() !== "");

const isFilled = computed(
    () => way.value?.fields.every((field) => form.values[field.name] || savedKeys.value[field.name]) ?? false,
);

// ----------[ Methods ]----------

function store(): void {
    form.transform((typed) => ({ ...typed, keys: chosenTokens() })).post(props.signInForm.storeHref, {
        only: ["errors"],
        preserveScroll: true,
        preserveState: true,
        onSuccess: finish,
    });
}

function chosenTokens(): Record<string, string> {
    const names = way.value?.fields.map((field) => field.name) ?? [];

    return Object.fromEntries(
        names.flatMap((name) => (savedKeys.value[name] ? [[name, savedKeys.value[name].token]] : [])),
    );
}

function finish(): void {
    form.reset("values");

    if (props.signInForm.cancelLabel) close();
}

function skip(): void {
    form.transform(() => ({ choice: "", values: {} })).post(props.signInForm.storeHref, {
        only: ["errors"],
        preserveScroll: true,
        preserveState: true,
    });
}

function refuse(): void {
    refusal.post(props.signInForm.refuseHref!, {
        preserveScroll: true,
        preserveState: true,
        onSuccess: close,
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
        <template v-if="signInForm.address">
            <ReplacedText :label="signInForm.addressLabel" :replaced="signInForm.address" />
        </template>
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
            <template v-if="field.type === 'key'">
                <KeyField
                    v-model="form.values[field.name]"
                    v-model:saved="savedKeys[field.name]"
                    :label="field.label"
                    :hint="form.errors.values ? undefined : signInForm.note"
                    :error="form.errors.values"
                    :picker="signInForm.keyPicker"
                    @submit="store"
                />
            </template>
            <template v-else>
                <Field v-model="form.values[field.name]" :label="field.label" @submit="store" />
            </template>
        </template>
        <StepButtons class="ml-auto">
            <template v-if="signInForm.refuseHref">
                <GhostButton :disabled="refusal.processing" data-service-sign-in-refuse @click="refuse">
                    {{ translate("integrations.frontend.proposal_review.refuse") }}
                </GhostButton>
            </template>
            <template v-if="signInForm.cancelLabel">
                <GhostButton data-service-sign-in-cancel @click="close">{{ signInForm.cancelLabel }}</GhostButton>
            </template>
            <template v-if="signInForm.skipLabel">
                <GhostButton data-service-sign-in-skip @click="skip">{{ signInForm.skipLabel }}</GhostButton>
            </template>
            <PrimaryButton :pending="form.processing" :disabled="!isFilled" data-service-sign-in-submit @click="store">
                {{ signInForm.submit }}
            </PrimaryButton>
        </StepButtons>
    </ServiceForm>
</template>
