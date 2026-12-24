<script setup lang="ts">
import { useForm } from "@inertiajs/vue3";
import { computed, onMounted } from "vue";
import GhostButton from "@components/button/GhostButton.vue";
import PrimaryButton from "@components/button/PrimaryButton.vue";
import SkeletonBar from "@components/feedback/SkeletonBar.vue";
import Spinner from "@components/feedback/Spinner.vue";
import Field from "@components/form/Field.vue";
import StepButtons from "@components/layout/StepButtons.vue";
import { translate } from "@shared/translate";
import { useDialog } from "@shared/useDialog";
import ServiceForm from "./ServiceForm.vue";
import type { ProposalReadingFormData } from "@generated/types/integrations";

/**
 * The address an agent gave in place of a description. It is read as soon as this opens, and what stands there replaces
 * it; when that fails it says why and can be tried again.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    readingForm: ProposalReadingFormData;
}>();

defineOptions({
    inheritAttrs: false,
});

const ADDRESS_LABEL = translate("integrations.frontend.proposal_reading.address");
const REFUSE_LABEL = translate("integrations.frontend.proposal_review.refuse");
const RETRY_LABEL = translate("integrations.frontend.proposal_reading.retry");

// ----------[ State ]----------

const reading = useForm<{
    address: string;
}>({
    address: props.readingForm.address,
});

const refusal = useForm({});

// ----------[ Composables ]----------

const { close } = useDialog();

// ----------[ Computed ]----------

const isReading = computed(() => reading.processing || reading.wasSuccessful);

// ----------[ Lifecycle ]----------

onMounted(read);

// ----------[ Methods ]----------

function read(): void {
    reading.clearErrors().post(props.readingForm.readHref, {
        only: ["errors"],
        preserveScroll: true,
        preserveState: true,
    });
}

function refuse(): void {
    reading.cancel();
    refusal.post(props.readingForm.refuseHref, { preserveScroll: true, preserveState: true, onSuccess: close });
}
</script>

<template>
    <ServiceForm class="p-4" data-proposal-reading-form @submit="read">
        <Field :model-value="reading.address" :label="ADDRESS_LABEL" :error="reading.errors.address" readonly />
        <template v-if="isReading">
            <div class="flex flex-col gap-3" role="status" data-proposal-reading>
                <p class="m-0 flex items-center gap-2 text-field text-text-2">
                    <Spinner size="md" />
                    {{ readingForm.status }}
                </p>
                <SkeletonBar class="w-3/4" />
                <SkeletonBar class="w-1/2" />
            </div>
        </template>
        <StepButtons class="ml-auto">
            <GhostButton :disabled="refusal.processing" data-proposal-refuse @click="refuse">
                {{ REFUSE_LABEL }}
            </GhostButton>
            <template v-if="!isReading">
                <PrimaryButton data-proposal-read-again @click="read">{{ RETRY_LABEL }}</PrimaryButton>
            </template>
        </StepButtons>
    </ServiceForm>
</template>
