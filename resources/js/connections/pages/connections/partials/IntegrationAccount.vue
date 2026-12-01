<script setup lang="ts">
import { router } from "@inertiajs/vue3";
import { ref } from "vue";
import Button from "@library/Button";
import ConfirmAction from "@library/ConfirmAction";
import SettingGroup from "@library/SettingGroup";
import SettingRow from "@library/SettingRow";
import StateBadge from "@library/StateBadge";
import { keyedPost } from "@library/keyedPost";
import { newRequestId } from "@library/requestId";
import { disconnect, retry } from "@generated/routes/connections/integrations";
import type { IntegrationAccountData, IntegrationAccountStatus } from "@library/CoreTypes";

/**
 * One of the owner's accounts at a service: as whom, at which instance, where it stands, and the actions the server
 * allows on it now.
 */
const props = defineProps<{ account: IntegrationAccountData }>();

const STATUS_WORDS: Record<IntegrationAccountStatus, string> = {
    active: "Connected",
    "reconnect-required": "Needs connecting again",
    disconnecting: "Disconnected here; the service is still being told",
    disconnected: "Disconnected",
};

const pending = ref(false);

function disconnectAccount(): void {
    router.delete(disconnect.url(props.account.id), {
        data: { generation: String(props.account.generation) },
        preserveScroll: true,
        onStart: () => (pending.value = true),
        onFinish: () => (pending.value = false),
    });
}

function retryCleanup(): void {
    pending.value = true;
    keyedPost(retry.url(props.account.id), {}, newRequestId(), {
        onAccepted: () => undefined,
        onRefused: () => undefined,
        onUncertain: () => undefined,
        onFinish: () => (pending.value = false),
    });
}
</script>

<template>
    <SettingGroup :label="`Connected as ${account.label}`" :data-integration-account="account.id">
        <SettingRow title="Instance">{{ account.instance }}</SettingRow>
        <SettingRow title="Status" :hint="account.reason || undefined">
            <StateBadge :label="STATUS_WORDS[account.status]" :tone="account.status === 'active' ? 'good' : 'quiet'" />
        </SettingRow>
        <template v-if="account.actions.includes('disconnect')">
            <SettingRow
                title="Disconnect"
                :hint="
                    account.isFromGithubCli
                        ? 'New uses stop at once; the GitHub CLI on this machine stays signed in.'
                        : 'New uses stop at once; the service is told afterwards.'
                "
            >
                <ConfirmAction
                    label="Disconnect"
                    :question="`Disconnect ${account.label}? New uses stop at once.`"
                    confirm-label="Disconnect"
                    :pending="pending"
                    @confirm="disconnectAccount"
                />
            </SettingRow>
        </template>
        <template v-if="account.actions.includes('retry-cleanup')">
            <SettingRow title="Cleanup at the service" hint="The service has not confirmed the disconnect yet.">
                <Button size="small" :pending="pending" @click="retryCleanup">Try the cleanup again</Button>
            </SettingRow>
        </template>
    </SettingGroup>
</template>
