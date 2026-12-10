<script setup lang="ts">
import Input from "@components/form/Input.vue";
import { configureShareGateway } from "@generated/routes/sharing";
import type { GatewayConfigureSectionData } from "@generated/types/sharing";
import ReceiptRecovery from "@components/form/ReceiptRecovery.vue";
import { useKeyedForm } from "@shared/keyedPost";
import { reactive } from "vue";
import Button from "@components/button/Button.vue";
import FormErrors from "@components/form/FormErrors.vue";
import Select from "@components/form/Select.vue";
import Toggle from "@components/form/Toggle.vue";

/**
 * The form that configures a share gateway, a native part of the gateway settings: its secrets are typed into
 * password fields, as many as are needed, and never shown again; each save carries a new Idempotency-Key, and a
 * refused save keeps what was typed except the secret values.
 */
const props = defineProps<GatewayConfigureSectionData>();

const action = useKeyedForm();
const form = reactive({
    gatewayKey: props.gatewayKeys[0] ?? "",
    executableVersion: "",
    providerHost: "",
    publicOrigin: "https://",
    listenerPort: 8100,
    secrets: [{ name: "", value: "" }] as { name: string; value: string }[],
    makeDefault: false,
});

function configure(): void {
    if (action.uncertain.value !== undefined) {
        void action.retry();

        return;
    }

    if (action.busy.value) {
        return;
    }

    action.send(
        configureShareGateway(),
        { ...form, secrets: form.secrets.filter((secret) => secret.name !== "") },
        { onAccepted: () => form.secrets.forEach((secret) => (secret.value = "")) },
    );
}

function addSecret(): void {
    form.secrets.push({ name: "", value: "" });
}
</script>

<template>
    <form class="flex flex-col gap-2" aria-label="Configure a gateway" @submit.prevent="configure">
        <label class="flex flex-col">
            <span>Gateway</span>
            <Select v-model="form.gatewayKey" :options="gatewayKeys.map((key) => ({ value: key, label: key }))" />
        </label>
        <label class="flex flex-col"><span>Driver version</span><Input v-model="form.executableVersion" /></label>
        <label class="flex flex-col"><span>Provider host</span><Input v-model="form.providerHost" /></label>
        <label class="flex flex-col"
            ><span>Fixed public address</span><Input v-model="form.publicOrigin" type="url"
        /></label>
        <label class="flex flex-col"
            ><span>Listener port</span
            ><Input
                :model-value="String(form.listenerPort)"
                type="number"
                @update:model-value="form.listenerPort = Number($event)"
        /></label>
        <fieldset class="flex flex-col gap-1">
            <legend>Secrets</legend>
            <template v-for="(secret, index) in form.secrets" :key="index">
                <div class="flex gap-2">
                    <Input v-model="secret.name" placeholder="Name" />
                    <Input
                        v-model="secret.value"
                        type="password"
                        autocomplete="new-password"
                        placeholder="Leave blank to keep the stored one"
                    />
                </div>
            </template>
            <Button type="button" @click="addSecret">Add a secret</Button>
        </fieldset>
        <label class="flex items-center gap-2"
            ><Toggle v-model="form.makeDefault" label="Make it the default once it is ready" /><span
                >Make it the default once it is ready</span
            ></label
        >
        <Button type="submit" :disabled="action.busy.value">Save gateway</Button>
        <ReceiptRecovery :action="action" />
        <FormErrors :errors="action.form.errors" />
    </form>
</template>
