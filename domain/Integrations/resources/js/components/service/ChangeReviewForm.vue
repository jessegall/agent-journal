<script setup lang="ts">
import { useForm } from "@inertiajs/vue3";
import { ref } from "vue";
import BaseButton from "@components/button/BaseButton.vue";
import GhostButton from "@components/button/GhostButton.vue";
import PrimaryButton from "@components/button/PrimaryButton.vue";
import Icon from "@components/icon/Icon.vue";
import StepButtons from "@components/layout/StepButtons.vue";
import { translate } from "@shared/translate";
import { useDialog } from "@shared/useDialog";
import ActionList from "./ActionList.vue";
import ChangedActionItem from "./ChangedActionItem.vue";
import ChangeNotice from "./ChangeNotice.vue";
import ReplacedText from "./ReplacedText.vue";
import ServiceForm from "./ServiceForm.vue";
import type { ChangeReviewFormData } from "@generated/types/integrations";

/**
 * The review of a change an agent proposes to an integration: what is new, changed or removed, and on request what
 * stays. Once a newer change came, or the integration changed, it can only be closed.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    changeForm: ChangeReviewFormData;
}>();

defineOptions({
    inheritAttrs: false,
});

const NAME_LABEL = translate("integrations.frontend.proposal_review.name");
const ADDRESS_LABEL = translate("integrations.frontend.proposal_review.address");
const ALLOW_ALL_LINE = translate("integrations.frontend.change_review.ends_allow_all");
const CLOSE_LABEL = translate("core.frontend.words.close");
const REFUSE_LABEL = translate("integrations.frontend.proposal_review.refuse");
const APPROVE_LABEL = translate("integrations.frontend.proposal_review.approve");

// ----------[ State ]----------

const showsUnchanged = ref(false);
const approval = useForm({});
const refusal = useForm({});

// ----------[ Composables ]----------

const { close } = useDialog();

// ----------[ Methods ]----------

function approve(): void {
    if (!props.changeForm.canApprove) return;

    approval.post(props.changeForm.approveHref, { preserveScroll: true, preserveState: true, onSuccess: close });
}

function refuse(): void {
    refusal.post(props.changeForm.refuseHref, { preserveScroll: true, preserveState: true, onSuccess: close });
}
</script>

<template>
    <ServiceForm class="p-4" data-change-review-form @submit="approve">
        <template v-if="changeForm.notice"><ChangeNotice :notice="changeForm.notice" /></template>
        <template v-if="changeForm.name.previous">
            <ReplacedText :label="NAME_LABEL" :replaced="changeForm.name" />
        </template>
        <ReplacedText :label="ADDRESS_LABEL" :replaced="changeForm.address" />
        <div class="flex flex-col gap-2">
            <template v-if="changeForm.changes.length > 0">
                <ActionList>
                    <template v-for="action in changeForm.changes" :key="action.key">
                        <ChangedActionItem :action="action" />
                    </template>
                </ActionList>
            </template>
            <template v-if="changeForm.unchanged.length > 0">
                <BaseButton
                    class="flex w-fit items-center gap-1.5 rounded-control px-1 text-small text-text-3 hover:text-text"
                    :aria-expanded="showsUnchanged"
                    data-unchanged-actions
                    @click="showsUnchanged = !showsUnchanged"
                >
                    {{ changeForm.unchangedLabel }}
                    <Icon name="chevron" :size="12" :class="{ 'rotate-90': showsUnchanged }" />
                </BaseButton>
                <template v-if="showsUnchanged">
                    <ActionList>
                        <template v-for="action in changeForm.unchanged" :key="action.key">
                            <ChangedActionItem :action="action" />
                        </template>
                    </ActionList>
                </template>
            </template>
        </div>
        <StepButtons class="flex-1">
            <span class="mr-auto text-small text-text-3">
                <template v-if="changeForm.endsAllowAll">{{ ALLOW_ALL_LINE }}</template>
            </span>
            <template v-if="changeForm.canApprove">
                <GhostButton :disabled="approval.processing || refusal.processing" data-change-refuse @click="refuse">
                    {{ REFUSE_LABEL }}
                </GhostButton>
            </template>
            <template v-else>
                <GhostButton data-change-close @click="close">{{ CLOSE_LABEL }}</GhostButton>
            </template>
            <PrimaryButton
                :pending="approval.processing"
                :disabled="!changeForm.canApprove || refusal.processing"
                data-change-approve
                @click="approve"
            >
                {{ APPROVE_LABEL }}
            </PrimaryButton>
        </StepButtons>
    </ServiceForm>
</template>
