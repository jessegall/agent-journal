<script setup lang="ts">
import type { IntegrationServiceData } from "@generated/types/connections";
import { reconnect, start } from "@generated/routes/connections/integrations";
import Button from "@library/Button";
import Field from "@library/Field";
import Input from "@library/Input";
import { keyedPost } from "@library/keyedPost";
import { newRequestId } from "@library/requestId";
import { computed, nextTick, ref, useTemplateRef } from "vue";

/**
 * The Integrations reader's Connect: the hosted address, or for GitHub and GitLab a self-hosted one through one address
 * field; an account the service stopped accepting is connected again instead (Home v6 steps 36 and 37).
 */
const props = defineProps<{ service: IntegrationServiceData; savedBase: string; reconnectAccountId: string }>();

const form = ref<{ address: string; error: string } | null>(null);
const failedAddress = ref("");
const status = ref("");
const refusal = ref("");
const busy = ref(false);
const addressField = useTemplateRef<InstanceType<typeof Input>>("addressField");
const selfHostedButton = useTemplateRef<HTMLElement>("selfHostedButton");
let requestId = newRequestId();

const canConnect = computed(() => props.reconnectAccountId !== "" || props.service.actions.includes("connect"));
const placeholder = computed(() => `https://${new URL(props.service.defaultBase).hostname.split(".")[0]}.example.com`);
const primaryLabel = computed(() => {
    if (props.reconnectAccountId !== "") return "Connect again";

    return refusal.value !== "" && failedAddress.value === "" ? "Try again" : `Connect ${props.service.label}`;
});
const selfHostedLabel = computed(() =>
    failedAddress.value !== "" ? "Try that address again" : `Connect a self-hosted ${props.service.label}`,
);

function connect(baseAddress: string): void {
    busy.value = true;
    refusal.value = "";
    status.value = `Opening ${props.service.label}…`;
    const isAgain = props.reconnectAccountId !== "";
    const address = isAgain ? reconnect(props.reconnectAccountId).url : start(props.service.key).url;
    keyedPost(address, isAgain ? { requestId } : { requestId, baseAddress }, requestId, {
        onAccepted: (flash) => {
            const handoff = flash.integrationHandoff;
            if (typeof handoff === "string") {
                window.location.assign(handoff);
            }
        },
        onRefused: (reason) => {
            busy.value = false;
            status.value = "";
            refusal.value = reason ?? `${props.service.label} did not connect.`;
            failedAddress.value = baseAddress === props.service.defaultBase ? "" : baseAddress;
            requestId = newRequestId();
        },
        onUncertain: () => {
            busy.value = false;
            status.value = "The journal did not answer; press Connect again to go on with the same connection.";
        },
    });
}

function startingAddress(): string {
    if (failedAddress.value !== "") return failedAddress.value;

    return props.savedBase === props.service.defaultBase ? "" : props.savedBase;
}

async function openForm(): Promise<void> {
    form.value = { address: startingAddress(), error: "" };
    refusal.value = "";
    await nextTick();
    addressField.value?.focus();
}

async function closeForm(): Promise<void> {
    form.value = null;
    await nextTick();
    selfHostedButton.value?.focus();
}

function connectSelfHosted(): void {
    if (form.value === null) return;
    const address = form.value.address.trim().replace(/\/+$/, "");
    if (!/^https:\/\/[^\s/]+\.[^\s/]+/.test(address)) {
        form.value.error =
            address === "" ? "Enter its web address first" : "Enter the full address, starting with https://";
        addressField.value?.focus();
        return;
    }
    const base = new URL(address).origin;
    form.value = null;
    connect(base);
}
</script>

<template>
    <div class="flex flex-col gap-2" data-integration-connect>
        <template v-if="form === null">
            <div class="flex flex-wrap gap-2">
                <Button
                    variant="primary"
                    size="sm"
                    :disabled="busy || !canConnect"
                    :pending="busy"
                    data-integration-action="connect"
                    @click="connect(service.defaultBase)"
                >
                    {{ primaryLabel }}
                </Button>
                <template v-if="service.supportsSelfHosting && reconnectAccountId === ''">
                    <span ref="selfHostedButton" class="contents">
                        <Button
                            variant="bordered"
                            size="sm"
                            :disabled="busy || !canConnect"
                            data-integration-action="self-hosted"
                            @click="openForm"
                        >
                            {{ selfHostedLabel }}
                        </Button>
                    </span>
                </template>
            </div>
        </template>
        <template v-else>
            <form
                class="flex flex-col gap-2"
                data-integration-self-hosted
                novalidate
                @submit.prevent="connectSelfHosted"
                @keydown.esc.prevent.stop="closeForm"
            >
                <b class="text-body text-text">Connect a self-hosted {{ service.label }}</b>
                <Field
                    label="Its web address"
                    :hint="
                        form.error === ''
                            ? `The address you open your ${service.label} at. The journal sends you there to authorize it.`
                            : undefined
                    "
                    :error="form.error === '' ? undefined : form.error"
                >
                    <template #default="{ id, describedBy, invalid }">
                        <Input
                            :id="id"
                            ref="addressField"
                            v-model="form.address"
                            type="url"
                            inputmode="url"
                            autocomplete="url"
                            spellcheck="false"
                            :placeholder="placeholder"
                            :aria-describedby="describedBy"
                            :invalid="invalid"
                            @input="form.error = ''"
                        />
                    </template>
                </Field>
                <div class="flex gap-2">
                    <Button variant="primary" size="sm" type="submit" data-integration-action="self-hosted-connect"
                        >Connect</Button
                    >
                    <Button size="sm" @click="closeForm">Cancel</Button>
                </div>
            </form>
        </template>
        <template v-if="status">
            <p class="m-0 text-small text-text-2" role="status">{{ status }}</p>
        </template>
        <template v-if="refusal">
            <p class="m-0 text-small text-danger" role="alert">{{ refusal }}</p>
        </template>
    </div>
</template>
