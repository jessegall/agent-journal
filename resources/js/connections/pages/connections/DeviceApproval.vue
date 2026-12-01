<script setup lang="ts">
import { setLayoutProps } from "@inertiajs/vue3";
import { computed, ref } from "vue";
import Button from "@library/Button";
import PageHeader from "@library/PageHeader";
import { keyedPost } from "@library/keyedPost";
import { newRequestId } from "@library/requestId";
import { dateTimeWithZone } from "@library/format";
import { approve } from "@generated/routes/connections/devices";
import type { DeviceApprovalPage } from "@library/CoreTypes";

/**
 * A terminal's request as the owner checks it before approving: the code to compare, the project, device and journal,
 * what it grants and when it expires. A revoked request shows neither code nor device, and an ended one offers no
 * Approve; the outcome line stays in every state so the change after Approve is announced.
 */
const props = defineProps<{ request: DeviceApprovalPage["request"] }>();

setLayoutProps({ title: "Approve a terminal" });

const isRevoked = computed(
    () =>
        props.request !== null &&
        props.request !== undefined &&
        (props.request.isBindingRevoked || props.request.state === "revoked"),
);
const canApprove = computed(() => props.request?.state === "pending" && !props.request.isBindingRevoked);
const pending = ref(false);

const outcome = computed(() => {
    if (canApprove.value || !props.request) return "";
    if (props.request.isBindingRevoked)
        return "This project's connection was revoked, so this terminal cannot be approved.";
    if (props.request.state === "approved" || props.request.state === "issued")
        return "Approved. Return to your terminal.";
    if (props.request.state === "expired") {
        return "Expired: this terminal can no longer be approved. Run the journal command again in the terminal to get a new code.";
    }

    return "This terminal sign-in was revoked. Run the journal command again in the terminal to ask anew.";
});

function approveRequest(): void {
    if (!props.request) return;
    pending.value = true;
    keyedPost(approve.url(props.request.userCode), {}, newRequestId(), {
        onAccepted: () => undefined,
        onRefused: () => undefined,
        onUncertain: () => undefined,
        onFinish: () => (pending.value = false),
    });
}
</script>

<template>
    <div class="h-full overflow-y-auto" scroll-region>
        <PageHeader title="Approve a terminal" />
        <template v-if="!request">
            <div class="px-4 pb-4"><p data-device-missing>This terminal request is not available.</p></div>
        </template>
        <template v-else>
            <div class="space-y-3 px-4 pb-4" data-device-approval>
                <template v-if="!isRevoked">
                    <p class="text-small text-text-3">
                        Expires <time :datetime="request.expiresAt">{{ dateTimeWithZone(request.expiresAt) }}</time>
                    </p>
                    <dl class="grid grid-cols-[max-content_1fr] gap-x-6 gap-y-2">
                        <dt class="text-text-3">Project</dt>
                        <dd>{{ request.projectLabel }} / {{ request.environmentLabel }}</dd>
                        <dt class="text-text-3">Device</dt>
                        <dd>{{ request.machineLabel }}</dd>
                        <dt class="text-text-3">Journal</dt>
                        <dd>{{ request.journalOrigin }}</dd>
                        <dt class="text-text-3">Compare code</dt>
                        <dd data-device-code>{{ request.userCode }}</dd>
                        <dt class="text-text-3">Access</dt>
                        <dd>Run permitted commands as you in {{ request.projectLabel }} for up to 12 hours</dd>
                    </dl>
                </template>
                <template v-if="canApprove">
                    <p class="text-text-3">Approve only when the terminal shows this same code.</p>
                    <Button variant="primary" :pending="pending" data-device-approve @click="approveRequest"
                        >Approve</Button
                    >
                </template>
                <p role="status" data-device-outcome>{{ outcome }}</p>
                <template v-if="isRevoked || request.state === 'expired'">
                    <Button href="/connections" size="small">Return to Settings</Button>
                </template>
            </div>
        </template>
    </div>
</template>
