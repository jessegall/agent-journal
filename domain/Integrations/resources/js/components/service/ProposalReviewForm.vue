<script setup lang="ts">
import { useForm } from "@inertiajs/vue3";
import { toRef } from "vue";
import GhostButton from "@components/button/GhostButton.vue";
import PrimaryButton from "@components/button/PrimaryButton.vue";
import Field from "@components/form/Field.vue";
import FieldNote from "@components/form/FieldNote.vue";
import StepButtons from "@components/layout/StepButtons.vue";
import SegmentedControl from "@components/tabs/SegmentedControl.vue";
import { translate } from "@shared/translate";
import { useDialog } from "@shared/useDialog";
import ProposedActionItem from "./ProposedActionItem.vue";
import ServiceForm from "./ServiceForm.vue";
import { useActionTicks } from "./useActionTicks";
import type { ActionChoiceData, IntegrationReach, ProposalReviewFormData } from "@generated/types/integrations";

/**
 * The review of an integration an agent proposes: its name, where it is used, where its requests go, and its actions in
 * those agents do at once and those that ask first.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    proposalForm: ProposalReviewFormData;
}>();

defineOptions({
    inheritAttrs: false,
});

const NAME_LABEL = translate("integrations.frontend.proposal_review.name");
const REACH_LABEL = translate("integrations.frontend.proposal_review.reach");
const ADDRESS_LABEL = translate("integrations.frontend.proposal_review.address");
const REFUSE_LABEL = translate("integrations.frontend.proposal_review.refuse");
const APPROVE_LABEL = translate("integrations.frontend.proposal_review.approve");

// ----------[ State ]----------

const form = useForm<{
    name: string;
    reach: IntegrationReach;
    chosen: ActionChoiceData;
}>({
    name: props.proposalForm.name,
    reach: props.proposalForm.reaches[0].value,
    chosen: { isAll: true, except: [] },
});

const refusal = useForm({});

// ----------[ Composables ]----------

const { close } = useDialog();
const { isTicked, tick } = useActionTicks(toRef(form, "chosen"));

// ----------[ Methods ]----------

function approve(): void {
    form.post(props.proposalForm.approveHref, { preserveScroll: true, preserveState: true, onSuccess: close });
}

function refuse(): void {
    refusal.post(props.proposalForm.refuseHref, { preserveScroll: true, preserveState: true, onSuccess: close });
}
</script>

<template>
    <ServiceForm class="p-4" data-proposal-review-form @submit="approve">
        <div class="grid grid-cols-2 gap-4 max-[480px]:grid-cols-1">
            <Field v-model="form.name" class="min-w-0" :label="NAME_LABEL" :error="form.errors.name" />
            <Field :label="REACH_LABEL" class="min-w-0">
                <div class="flex h-10 items-center">
                    <SegmentedControl
                        v-model="form.reach"
                        class="w-full"
                        fills
                        :label="REACH_LABEL"
                        :items="proposalForm.reaches"
                    />
                </div>
            </Field>
        </div>
        <Field :model-value="proposalForm.address" :label="ADDRESS_LABEL" readonly />
        <template v-for="group in proposalForm.groups" :key="group.title">
            <section class="flex flex-col gap-1.5" data-proposed-group>
                <h3 class="m-0 flex items-center gap-2 text-field font-semibold">
                    {{ group.title }}
                    <span class="text-small font-normal text-text-3">{{ group.actions.length }}</span>
                </h3>
                <ul class="m-0 flex list-none flex-col divide-y divide-border rounded-card border border-border p-0">
                    <template v-for="action in group.actions" :key="action.key">
                        <ProposedActionItem
                            :action="action"
                            :is-ticked="isTicked(action.key)"
                            @tick="tick(action.key)"
                        />
                    </template>
                </ul>
            </section>
        </template>
        <template v-if="form.errors.chosen">
            <FieldNote tone="error" role="alert">{{ form.errors.chosen }}</FieldNote>
        </template>
        <StepButtons class="ml-auto">
            <GhostButton :disabled="form.processing || refusal.processing" data-proposal-refuse @click="refuse">
                {{ REFUSE_LABEL }}
            </GhostButton>
            <PrimaryButton
                :pending="form.processing"
                :disabled="refusal.processing"
                data-proposal-approve
                @click="approve"
            >
                {{ APPROVE_LABEL }}
            </PrimaryButton>
        </StepButtons>
    </ServiceForm>
</template>
