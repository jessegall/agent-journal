<script setup lang="ts">
import Button from "@library/Button";
import { keyedPost } from "@library/keyedPost";
import { newRequestId } from "@library/requestId";
import { approveDispatch, refuseDispatch } from "@library/sessionStarts";
import { ref } from "vue";

/**
 * Approval for another project, above the parent's composer: the helper a parent asked for, the project and machine
 * it would work on, how it would work in its files, what it may do and the work. Approve starts exactly that helper,
 * Refuse starts nothing; a changed request is refused and the parent asks again.
 */
const props = defineProps<{
    request: {
        id: string;
        digest: string;
        helperName: string;
        project: string;
        machine: string;
        mode: "direct" | "worktree";
        access: string;
        work: string;
    };
}>();
const emit = defineEmits<{ decided: [decision: "approved" | "declined"] }>();

const isDeciding = ref(false);
const refusal = ref<string | null>(null);

function decide(decision: "approved" | "declined"): void {
    if (isDeciding.value) {
        return;
    }

    const route = decision === "approved" ? approveDispatch : refuseDispatch;
    const key = newRequestId();
    isDeciding.value = true;
    refusal.value = null;
    keyedPost(route.url(props.request.id), { digest: props.request.digest }, key, {
        onAccepted: () => emit("decided", decision),
        onRefused: (reason) => (refusal.value = reason ?? "The decision was not taken."),
        onUncertain: () => (refusal.value = "We could not confirm the decision."),
        onFinish: () => (isDeciding.value = false),
    });
}
</script>

<template>
    <section class="rounded border border-border p-3" aria-label="Approval for another project" data-dispatch-approval>
        <b class="block text-title font-medium text-text">Approval for another project</b>
        <p class="m-0 text-small text-text-3" data-dispatch-summary>
            {{ request.helperName }} · {{ request.project }} on {{ request.machine }} ·
            {{ request.mode === "worktree" ? "its own Git worktree" : "the files directly" }} · {{ request.access }}
        </p>
        <p class="m-0 mt-1 text-small text-text" data-dispatch-work>{{ request.work }}</p>
        <p v-if="refusal" class="m-0 mt-1 text-small text-danger" role="alert">{{ refusal }}</p>
        <div class="mt-2 flex gap-2">
            <Button variant="primary" :pending="isDeciding" data-dispatch-approve @click="decide('approved')"
                >Approve</Button
            >
            <Button :disabled="isDeciding" data-dispatch-decline @click="decide('declined')">Decline</Button>
        </div>
    </section>
</template>
