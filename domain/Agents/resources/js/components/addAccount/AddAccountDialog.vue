<script setup lang="ts">
import { useForm } from "@inertiajs/vue3";
import { computed, ref, useId } from "vue";
import Button from "@components/button/Button.vue";
import IconButton from "@components/button/IconButton.vue";
import Dialog from "@components/dialog/Dialog.vue";
import DialogHeader from "@components/dialog/DialogHeader.vue";
import OutcomeMark from "@components/feedback/OutcomeMark.vue";
import OutcomeText from "@components/feedback/OutcomeText.vue";
import StepBars from "@components/feedback/StepBars.vue";
import Field from "@components/form/Field.vue";
import OptionCards from "@components/form/OptionCards.vue";
import DriverIcon from "@components/icon/DriverIcon.vue";
import CenteredState from "@components/layout/CenteredState.vue";
import SegmentedControl from "@components/tabs/SegmentedControl.vue";
import SwitchCase from "@components/tabs/SwitchCase.vue";
import type { AddAccountDialogData } from "@generated/types/agents";

/**
 * Adds an account in a dialog of three steps, as the design draws it: choose the provider and how to sign in, paste
 * the login and name the account, and see it connected. Mount it when it opens, so it starts at the first step.
 */
const props = defineProps<{ dialog: AddAccountDialogData }>();
const emit = defineEmits<{ close: [] }>();

const SIGN_IN = "sign-in";

// The dialog's steps in order: choose how to sign in, give the login, connected.
const STEPS = ["choose", "login", "connected"] as const;
const step = ref<(typeof STEPS)[number]>("choose");
const stepNumber = computed(() => STEPS.indexOf(step.value) + 1);
const provider = ref(props.dialog.providers[0]?.value ?? "");
const method = ref<string | null>(null);
const formId = `add-account-${useId()}`;
const form = useForm({ provider: provider.value, label: "", secret: "" });

const chosen = computed(() => props.dialog.providers.find((choice) => choice.value === provider.value));
const providerItems = computed(() =>
    props.dialog.providers.map((choice) => ({ value: choice.value, label: choice.mark.label })),
);
const methodCards = computed(() =>
    chosen.value === undefined
        ? []
        : [{ value: SIGN_IN, title: chosen.value.methodTitle, aside: "", description: chosen.value.methodLine }],
);

function chooseProvider(value: string): void {
    provider.value = value;
    method.value = null;
}

function continueWithChoice(): void {
    if (method.value === null) return;

    form.provider = provider.value;
    step.value = "login";
}

function connect(): void {
    form.post(props.dialog.url, { preserveScroll: true, onSuccess: () => (step.value = "connected") });
}
</script>

<template>
    <Dialog :open="true" :title="dialog.title" @close="emit('close')">
        <template #header>
            <DialogHeader :title="dialog.title" @close="emit('close')">
                <template #trailing>
                    <StepBars :count="STEPS.length" :step="stepNumber" />
                </template>
            </DialogHeader>
        </template>
        <div class="flex min-h-[420px] flex-col gap-4" data-add-account>
            <SwitchCase :value="step">
                <template #choose>
                    <SegmentedControl
                        :label="dialog.providerLabel"
                        :items="providerItems"
                        :model-value="provider"
                        @update:model-value="chooseProvider"
                    >
                        <template #icon="{ value }">
                            <DriverIcon
                                :mark="dialog.providers.find((choice) => choice.value === value)?.mark ?? null"
                                :size="14"
                            />
                        </template>
                    </SegmentedControl>
                    <OptionCards
                        v-model="method"
                        :label="dialog.methodLabel"
                        :options="methodCards"
                        @confirm="continueWithChoice"
                    >
                        <template #icon>
                            <DriverIcon :mark="chosen?.mark ?? null" :size="18" />
                        </template>
                    </OptionCards>
                    <template v-if="method === null">
                        <div class="flex-1" />
                        <p class="text-meta leading-normal text-text-3">{{ dialog.chooseHint }}</p>
                    </template>
                </template>
                <template #login>
                    <template v-if="chosen !== undefined">
                        <div class="flex items-center gap-2 border-b border-line pb-4 text-small text-text-3">
                            <DriverIcon :mark="chosen.mark" :size="16" class="mr-0.5" />
                            {{ chosen.mark.label }} ·
                            <b class="font-medium text-text">{{ chosen.methodTitle }}</b>
                        </div>
                        <form :id="formId" class="flex flex-1 flex-col gap-3" @submit.prevent="connect">
                            <Field
                                v-model="form.secret"
                                :label="chosen.secretLabel"
                                :hint="chosen.secretHint"
                                :error="form.errors.secret"
                                code
                                secret
                            />
                            <Field
                                v-model="form.label"
                                :label="dialog.nameLabel"
                                :hint="dialog.nameHint"
                                :error="form.errors.label"
                            />
                        </form>
                    </template>
                </template>
                <template #connected>
                    <template v-if="chosen !== undefined">
                        <CenteredState role="status">
                            <OutcomeMark tone="success" data-mark="done">✓</OutcomeMark>
                            <h4 class="mt-1 font-semibold text-card text-text">{{ dialog.connectedTitle }}</h4>
                            <OutcomeText>
                                <b class="font-medium [overflow-wrap:anywhere] text-text">{{ form.label }}</b> ·
                                {{ chosen.mark.label }}
                            </OutcomeText>
                        </CenteredState>
                    </template>
                </template>
            </SwitchCase>
        </div>
        <template #footer>
            <SwitchCase :value="step">
                <template #choose>
                    <span class="flex-1" />
                    <Button :disabled="method === null" variant="primary" @click="continueWithChoice">{{
                        dialog.continueLabel
                    }}</Button>
                </template>
                <template #login>
                    <IconButton icon="back" :label="dialog.backLabel" @click="step = 'choose'" />
                    <span class="flex-1" />
                    <Button type="submit" :form="formId" variant="primary" :pending="form.processing">{{
                        dialog.connectLabel
                    }}</Button>
                </template>
                <template #connected>
                    <span class="flex-1" />
                    <Button variant="primary" @click="emit('close')">{{ dialog.doneLabel }}</Button>
                </template>
            </SwitchCase>
        </template>
    </Dialog>
</template>
