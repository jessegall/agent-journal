<script setup lang="ts">
import { ref } from "vue";
import Button from "@components/button/Button.vue";
import ConfirmAction from "@components/dialog/ConfirmAction.vue";
import EmptyState from "@components/feedback/EmptyState.vue";
import PageHeader from "@components/reader/PageHeader.vue";
import StateBadge from "@components/feedback/StateBadge.vue";
import { useKeyedForm } from "@shared/keyedPost";
import { newRequestId } from "@shared/requestId";
import { disableShareGateway, makeShareGatewayDefault } from "@generated/routes/sharing";
import type { GatewaysPage } from "@shared/CoreTypes";
import type { GatewayRevisionData } from "@generated/types/sharing";
import GatewayConfigureForm from "@components/sharing/GatewayConfigureForm.vue";

/**
 * The owner's share gateways: Offline while sharing is not running, then each revision with its endpoint, secrets by
 * name, readiness, the shares disabling it would revoke, and Make default and Disable; and the form that configures a
 * gateway.
 */
defineProps<{
    isSharingRunning: NonNullable<GatewaysPage["isSharingRunning"]>;
    revisions: NonNullable<GatewaysPage["revisions"]>;
    configure: NonNullable<GatewaysPage["configure"]>;
}>();


const change = useKeyedForm();
const selected = ref<string>();
const notice = ref("");

function submit(revision: GatewayRevisionData, route: ReturnType<typeof makeShareGatewayDefault> | ReturnType<typeof disableShareGateway>): void {
    if (change.form.processing || change.uncertain.value !== undefined) return;

    selected.value = revision.id;
    notice.value = "";
    change.send(route, {}, newRequestId(), {
        onUncertain: () => (notice.value = "The journal did not confirm the gateway change."),
    });
}

function disableQuestion(revision: GatewayRevisionData): string {
    const revoked = revision.dependentShares.length;

    return revoked === 0
        ? "Disable this gateway? No share uses it."
        : `Disable this gateway and revoke the ${revoked} shares that use it?`;
}
</script>

<template>
    <div class="h-full overflow-y-auto" scroll-region>
        <PageHeader title="Share gateways" />
        <div class="space-y-4 px-4 pb-4">
            <p v-if="change.form.errors.command || notice" role="alert">{{ change.form.errors.command ?? notice }}</p>
            <Button v-if="change.uncertain.value" variant="bordered" :pending="change.checkingReceipt.value" @click="change.retry">
                Check gateway change
            </Button>
            <template v-if="!isSharingRunning">
                <p role="status" class="rounded-card border border-warn p-3">Offline: start the sharing service.</p>
            </template>
            <section class="space-y-1">
                <p>The gateway provider can see the public address and everything a share shows.</p>
                <p>Turning off traffic inspection does not hide the content from the provider.</p>
            </section>
            <template v-if="revisions.length === 0">
                <EmptyState title="No gateway is configured yet." />
            </template>
            <template v-for="revision in revisions" :key="revision.id">
                <article class="space-y-2 rounded-card border border-line p-3" :data-gateway-revision="revision.id">
                    <header class="flex items-center gap-2">
                        <h2 class="font-medium">{{ revision.gatewayKey }} version {{ revision.version }}</h2>
                        <template v-if="revision.isDefault"><StateBadge label="Default" tone="good" /></template>
                        <template v-if="revision.isDisabled"><StateBadge label="Disabled" tone="quiet" /></template>
                    </header>
                    <p class="text-text-3">
                        {{ revision.publicOrigin }} through {{ revision.providerHost }}, version
                        {{ revision.executableVersion }}
                    </p>
                    <template v-if="revision.secretReferences.length > 0">
                        <p class="text-text-3">Secrets: {{ revision.secretReferences.join(", ") }}</p>
                    </template>
                    <template v-if="revision.setupProblems.length > 0">
                        <ul class="list-disc pl-5">
                            <template v-for="problem in revision.setupProblems" :key="problem"
                                ><li>{{ problem }}</li></template
                            >
                        </ul>
                    </template>
                    <template v-else
                        ><p>{{ revision.isDisabled ? "Disabled." : "Ready." }}</p></template
                    >
                    <template v-if="revision.isHealthy !== null"
                        ><p>{{ revision.isHealthy ? "Answering." : "Not answering health checks." }}</p></template
                    >
                    <template v-if="revision.dependentShares.length === 0">
                        <p class="text-text-3">No share uses this gateway.</p>
                    </template>
                    <template v-else>
                        <p class="text-text-3">Disabling revokes these shares:</p>
                        <ul>
                            <template v-for="share in revision.dependentShares" :key="share.id"
                                ><li>Share {{ share.number }} · {{ share.status }}</li></template
                            >
                        </ul>
                    </template>
                    <template v-if="!revision.isDisabled">
                        <div class="flex gap-2">
                            <template v-if="!revision.isDefault">
                                <Button size="small" :pending="change.form.processing && selected === revision.id" @click="submit(revision, makeShareGatewayDefault(revision.id))"
                                    >Make default</Button
                                >
                            </template>
                            <ConfirmAction
                                label="Disable"
                                :question="disableQuestion(revision)"
                                confirm-label="Disable"
                                :pending="change.form.processing && selected === revision.id"
                                @confirm="submit(revision, disableShareGateway(revision.id))"
                            />
                        </div>
                    </template>
                </article>
            </template>
            <GatewayConfigureForm v-bind="configure" />
        </div>
    </div>
</template>
