<script setup lang="ts">
import { goToStep } from "@shared/nextStep";
import { computed, useSlots } from "vue";
import Icon from "@components/icon/Icon.vue";
import GhostButton from "@components/button/GhostButton.vue";
import PrimaryButton from "@components/button/PrimaryButton.vue";
import StepButtons from "@components/layout/StepButtons.vue";
import { setupSlide } from "@/layouts/setupSlide";
import { useStepFooter } from "@shared/stepFooter";
import { useSetupSubmission } from "@shared/setupSubmission";
import type { SetupStepLayoutData } from "@generated/types/core";

/**
 * The buttons of a setup step: Back, what the page puts after it, and the way on. They stand below the step on a page,
 * and in the footer of a dialog of steps.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    layout: SetupStepLayoutData;
    isForm: boolean;
    formId: string;
}>();

const emit = defineEmits<{
    primary: [];
}>();

// ----------[ Composables ]----------

const slots = useSlots();
const submission = useSetupSubmission();
const footer = useStepFooter();

// ----------[ Computed ]----------

const back = computed(() => props.layout.back);
const primary = computed(() => props.layout.primary);
const hasActions = computed(() => primary.value !== undefined || slots.actions !== undefined);
const pushesActions = computed(() => hasActions.value && (footer.isInDialog || !props.layout.isCentred));

const buttonBarClasses = computed(() => {
    if (footer.isInDialog) return "w-full";
    if (!hasActions.value) return "absolute top-full left-0 mt-5";

    return props.layout.isCentred ? "w-full justify-center" : "w-full";
});

// ----------[ Methods ]----------

function pressPrimary(): void {
    if (props.isForm) return;

    emit("primary");
}

function goBack(): void {
    if (back.value?.dialog) goToStep(back.value);
    else setupSlide.goBack(back.value?.href ?? "");
}
</script>

<template>
    <template v-if="hasActions || back">
        <StepButtons :class="buttonBarClasses" data-setup-actions>
            <template v-if="back">
                <GhostButton :disabled="submission.isPending" data-setup-back @click="goBack">
                    <template v-if="!footer.isInDialog"><Icon name="chevron-back" :size="14" /></template>
                    {{ back.label }}
                </GhostButton>
            </template>
            <slot name="leading" />
            <template v-if="pushesActions">
                <span class="flex-1" />
            </template>
            <slot name="actions" />
            <template v-if="primary">
                <PrimaryButton
                    :type="isForm ? 'submit' : 'button'"
                    :form="isForm ? formId : undefined"
                    :pending="submission.isPending"
                    :disabled="submission.isDisabled"
                    :aria-label="submission.isPending ? submission.pendingLabel : undefined"
                    data-setup-action
                    @click="pressPrimary"
                >
                    {{ primary.label }}
                </PrimaryButton>
            </template>
        </StepButtons>
    </template>
</template>
