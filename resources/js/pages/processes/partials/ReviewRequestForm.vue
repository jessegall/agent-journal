<script setup lang="ts">
import Input from "@components/form/Input.vue";
import Textarea from "@components/form/Textarea.vue";
import Button from "@components/button/Button.vue";
import type { ProposalData, RequestWindowData } from "@generated/types/processes";
import type { RequestPayload } from "@inertiajs/core";
import { computed, nextTick, ref, useTemplateRef } from "vue";
import { approveProposal, approveSample as approveSampleRoute, refuseProposal } from "@generated/routes/processes";
import { useHostKey } from "@shared/hostKey";
import { useKeyedForm } from "@shared/keyedPost";

/**
 * The owner's actions on one request: approve one evidence sample, approve the proposal with its proven reader, or
 * refuse it with a reason. Approval is offered only while the request awaits it; each action names the revisions read.
 */
const props = defineProps<{
    data: RequestWindowData;
    proposal: ProposalData;
    digest: string;
}>();

const reason = ref("");
const readerRevision = ref("");
const proof = ref("");
const host = useHostKey();
const { form, send, retry, uncertain, checkingReceipt } = useKeyedForm();
const failure = computed(() => Object.values(form.errors)[0]);
const alert = useTemplateRef<HTMLElement>("alert");
const state = computed(() => props.data.request.state);
const hasContract = computed(() => props.proposal.revisions[0]?.contract.length > 0);
const canApprove = computed(
    () => props.proposal.state === "pending" && (state.value === "awaiting_approval" || !hasContract.value),
);

function post(path: string, body: RequestPayload): void {
    if (form.processing || uncertain.value !== undefined) return;

    send(path, body, crypto.randomUUID(), {
        onRefused: () => void nextTick(() => alert.value?.focus()),
        onUncertain: () => undefined,
    }, [host]);
}

function approveSample(): void {
    post(approveSampleRoute.url({ request: props.data.request.id }), {
        expected_revision: props.proposal.currentRevision,
        command_digest: props.digest,
    });
}

function approve(): void {
    post(approveProposal.url({ proposal: props.proposal.id }), {
        expected_revision: props.proposal.currentRevision,
        expected_active_revision: props.data.activeRevision,
        reader_revision: readerRevision.value === "" ? null : readerRevision.value,
        proof: proof.value === "" ? null : proof.value,
        reason: reason.value,
    });
}

function refuse(): void {
    post(refuseProposal.url({ proposal: props.proposal.id }), {
        reason: reason.value,
    });
}
</script>

<template>
    <form class="flex flex-col gap-2" aria-label="Review this proposal" @submit.prevent="approve">
        <template v-if="failure">
            <p ref="alert" tabindex="-1" role="alert">{{ failure }}</p>
        </template>
        <p v-if="uncertain" role="status">
            The journal did not confirm the review.
            <Button variant="bordered" :pending="checkingReceipt" @click="retry">Check review</Button>
        </p>
        <template v-if="state === 'awaiting_sample_approval' || state === 'awaiting_proof'">
            <Button variant="bordered" :disabled="form.processing || !!uncertain" @click="approveSample"> Allow one sample run of this exact line </Button>
        </template>
        <template v-if="hasContract">
            <label class="flex flex-col">
                <span>Checked reader revision</span>
                <Input v-model="readerRevision" />
            </label>
            <label class="flex flex-col">
                <span>Reader proof</span>
                <Input v-model="proof" />
            </label>
        </template>
        <label class="flex flex-col">
            <span>Reason</span>
            <Textarea v-model="reason" :rows="2" />
        </label>
        <div class="flex gap-2">
            <Button variant="primary" type="submit" :disabled="!canApprove || !!uncertain" :pending="form.processing">
                Approve revision {{ proposal.currentRevision }}
            </Button>
            <Button variant="bordered" :disabled="form.processing || !!uncertain" @click="refuse">Reject</Button>
        </div>
        <template v-if="!canApprove">
            <p>You can approve once the request is ready for review; a check first needs a checked reader.</p>
        </template>
    </form>
</template>
