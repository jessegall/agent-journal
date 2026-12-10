<script setup lang="ts">
import { retryShare, revokeShare } from "@generated/routes/sharing";
import type { ShareControlsSectionData } from "@generated/types/sharing";
import { useKeyedForm } from "@shared/keyedPost";
import { revealShareLink } from "@generated/routes/sharing";
import { usePage } from "@inertiajs/vue3";
import ReceiptRecovery from "@components/form/ReceiptRecovery.vue";
import FormErrors from "@components/form/FormErrors.vue";
import Button from "@components/button/Button.vue";
import { ref, watch } from "vue";
import CopyButton from "@components/button/CopyButton.vue";

/**
 * A share's direct controls as a native part of its page: reveal and copy its address, retry and revoke. The address
 * is fetched only when the owner reveals it, kept in this component alone and never in the page's data, and dropped
 * when the share changes or is revoked; a refused retry or revoke comes back as the page's errors, shown here.
 */
const props = defineProps<ShareControlsSectionData>();

const revealed = ref<string | null>(null);
const revealFailed = ref(false);
const page = usePage<{ errors: Record<string, string> }>();
const revealing = useKeyedForm();
const retrying = useKeyedForm();
const revoking = useKeyedForm();

watch(
    () => [props.id, props.canReveal],
    () => {
        revealed.value = null;
    },
);

/**
 * Reveals the address through the share's own action; it arrives as the answer's one-time flash, kept in this
 * component alone.
 */
function reveal(): void {
    revealFailed.value = false;
    if (revealing.busy.value) {
        if (revealing.uncertain.value !== undefined) void revealing.retry();

        return;
    }

    revealing.send(revealShareLink(props.id), {}, {
        onAccepted: (flash) => {
            const url = flash.revealedLink;
            revealed.value = typeof url === "string" ? url : null;
            revealFailed.value = revealed.value === null;
        },
        onRefused: () => (revealFailed.value = true),
        onUncertain: () => (revealFailed.value = true),
    });
}

function retry(): void {
    if (retrying.busy.value) {
        if (retrying.uncertain.value !== undefined) void retrying.retry();

        return;
    }

    retrying.send(retryShare({ share: props.id }), {}, {});
}

function revoke(): void {
    if (revoking.busy.value) {
        if (revoking.uncertain.value !== undefined) void revoking.retry();

        return;
    }

    revealed.value = null;
    revoking.send(revokeShare({ share: props.id }), {}, {});
}
</script>

<template>
    <div class="flex flex-col gap-2">
        <FormErrors :errors="page.props.errors" />
        <FormErrors :errors="retrying.form.errors" />
        <FormErrors :errors="revoking.form.errors" />
        <template v-if="canReveal">
            <section class="flex flex-col gap-2" aria-label="Public address">
                <template v-if="revealed">
                    <div class="flex items-center gap-2">
                        <code>{{ revealed }}</code>
                        <CopyButton :text="revealed" label="Copy the public address" />
                    </div>
                </template>
                <template v-else>
                    <Button type="button" @click="reveal">Reveal address</Button>
                </template>
                <template v-if="revealFailed">
                    <p>The address is not available.</p>
                </template>
            </section>
        </template>
        <ReceiptRecovery :action="revealing" />
        <ReceiptRecovery :action="retrying" />
        <ReceiptRecovery :action="revoking" />
        <div class="flex gap-2">
            <template v-if="canRetry">
                <Button type="button" @click="retry">Retry</Button>
            </template>
            <template v-if="canRevoke">
                <Button type="button" @click="revoke">{{ status === "proposed" ? "Dismiss" : "Revoke" }}</Button>
            </template>
        </div>
    </div>
</template>
