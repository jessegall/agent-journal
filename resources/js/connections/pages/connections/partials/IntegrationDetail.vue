<script setup lang="ts">
import type { IntegrationAccountData, IntegrationAttemptData } from '@library/CoreTypes';
import type { IntegrationServiceData } from '@generated/types/connections';
import { disconnect, reconnect, retry } from '@generated/routes/connections/integrations';
import Button from '@library/Button';
import { keyedPost } from '@library/keyedPost';
import { newRequestId } from '@library/requestId';
import { router } from '@inertiajs/vue3';
import { ref } from 'vue';
import IntegrationConnect from './IntegrationConnect.vue';
import IntegrationMark from './IntegrationMark.vue';

/**
 * The chosen service: its mark and name, each of the owner's accounts there with as whom, at which instance and where
 * it stands, what the service lets the journal do, and the actions the server allows now: Connect, Disconnect,
 * Connect again after the service stopped accepting the grant, and Try the cleanup again (Home v6 steps 36 and 37).
 */
const props = defineProps<{
  service: IntegrationServiceData;
  accounts: IntegrationAccountData[];
  attempts: IntegrationAttemptData[];
}>();

const notice = ref('');

const statusLine: Record<IntegrationAccountData['status'], string> = {
  active: 'Connected',
  'reconnect-required': 'Needs connecting again',
  disconnecting: 'Disconnected here; the service is still being told',
  disconnected: 'Disconnected',
};

const attemptLine: Record<string, string> = {
  reserved: 'Opening the service…',
  'awaiting-registration': 'Waiting for an administrator to register the journal at the service.',
  'awaiting-consent': 'Waiting for the service…',
  exchanging: 'Connecting…',
  'awaiting-confirmation': 'Confirm the account to finish connecting.',
};

function disconnectAccount(account: IntegrationAccountData): void {
  if (!window.confirm(`Disconnect ${account.label}? New uses stop at once.`)) {
    return;
  }
  router.delete(disconnect(account.id).url, {
    data: { generation: account.generation },
    preserveScroll: true,
    onSuccess: () => (notice.value = `${account.label} is disconnected.`),
  });
}

function connectAgain(account: IntegrationAccountData): void {
  const requestId = newRequestId();
  keyedPost(reconnect(account.id).url, { requestId }, requestId, {
    onAccepted: (flash) => {
      if (typeof flash.integrationHandoff === 'string') {
        window.location.assign(flash.integrationHandoff);
      }
    },
    onRefused: (reason) => (notice.value = reason ?? `${account.label} could not be connected again.`),
    onUncertain: () => (notice.value = 'The journal did not answer; try again.'),
  });
}

function retryCleanup(account: IntegrationAccountData): void {
  const requestId = newRequestId();
  keyedPost(retry(account.id).url, {}, requestId, {
    onAccepted: () => (notice.value = `The cleanup of ${account.label} is tried again now.`),
    onRefused: (reason) => (notice.value = reason ?? 'The cleanup could not be tried again.'),
    onUncertain: () => (notice.value = 'The journal did not answer; try again.'),
  });
}
</script>

<template>
  <div class="flex flex-col gap-4 p-4" :data-integration-detail="service.key">
    <div class="flex items-center gap-3">
      <IntegrationMark :provider="service.key" :label="service.label" :size="36" />
      <div>
        <h2 class="m-0 text-title font-medium text-text">{{ service.label }}</h2>
        <p class="m-0 text-small text-text-3">
          {{ accounts.some((account) => account.status === 'active') ? 'Connected' : 'Not connected' }}
        </p>
      </div>
    </div>

    <template v-for="account in accounts" :key="account.id">
        <article
         
         
          class="flex flex-col gap-1 rounded-card border border-line p-3"
          :data-integration-account="account.id"
        >
          <p class="m-0 text-body text-text">Connected as <b>{{ account.label }}</b></p>
          <p class="m-0 text-small text-text-3">{{ account.instance }} · {{ statusLine[account.status] }}</p>
          <template v-if="account.reason">
              <p class="m-0 text-small text-text-2" role="status">{{ account.reason }}</p>
          </template>
          <div class="flex gap-2 pt-1">
            <template v-if="account.actions.includes('reconnect')">
                <Button
                 
                  variant="primary"
                  data-integration-action="reconnect"
                  @click="connectAgain(account)"
                >
                  Connect again
                </Button>
            </template>
            <template v-if="account.actions.includes('disconnect')">
                <Button
                 
                  variant="bordered"
                  data-integration-action="disconnect"
                  @click="disconnectAccount(account)"
                >
                  Disconnect
                </Button>
            </template>
            <template v-if="account.actions.includes('retry-cleanup')">
                <Button
                 
                  variant="bordered"
                  data-integration-action="retry-cleanup"
                  @click="retryCleanup(account)"
                >
                  Try the cleanup again
                </Button>
            </template>
          </div>
        </article>
    </template>

    <template v-for="attempt in attempts" :key="attempt.id">
        <p class="m-0 text-small text-text-2" role="status">
          {{ attemptLine[attempt.phase] ?? attempt.reason }}
        </p>
    </template>

    <section>
      <h4 class="m-0 pb-1 text-small font-medium text-text-2">It lets the journal</h4>
      <ul class="m-0 flex list-disc flex-col gap-1 pl-5 text-body text-text">
        <template v-for="ability in service.abilities" :key="ability">
            <li>{{ ability }}</li>
        </template>
      </ul>
    </section>

    <template v-if="!accounts.some((account) => account.status === 'active')">
        <IntegrationConnect
         
          :service="service"
          :saved-base="accounts[0]?.instance ?? ''"
        />
    </template>
    <template v-if="notice">
        <p class="m-0 text-small text-text-2" role="status">{{ notice }}</p>
    </template>
  </div>
</template>
