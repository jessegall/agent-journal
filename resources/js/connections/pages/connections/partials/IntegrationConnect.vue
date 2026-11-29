<script setup lang="ts">
import type { IntegrationServiceData } from '@generated/types/connections';
import { start } from '@generated/routes/connections/integrations';
import Button from '@library/Button';
import { keyedPost } from '@library/keyedPost';
import { newRequestId } from '@library/requestId';
import { ref } from 'vue';

/**
 * Connect to one service: the hosted address by default, or for a service that supports it Self-hosted and the one
 * web address of the installation. Connect goes to the service in the same tab; until its real round trip is recorded
 * it says so instead of offering a Connect that would not come back (Home v6 step 36).
 */
const props = defineProps<{ service: IntegrationServiceData; savedBase: string }>();

const selfHosted = ref(props.savedBase !== '' && props.savedBase !== props.service.defaultBase);
const address = ref(selfHosted.value ? props.savedBase : '');
const status = ref('');
const refusal = ref('');
const busy = ref(false);
let requestId = newRequestId();

function connect(): void {
  const baseAddress = selfHosted.value ? address.value.trim() : props.service.defaultBase;
  busy.value = true;
  refusal.value = '';
  status.value = `Opening ${props.service.label}…`;
  keyedPost(start(props.service.key).url, { requestId, baseAddress }, requestId, {
    onAccepted: (flash) => {
      const handoff = flash.integrationHandoff;
      if (typeof handoff === 'string') {
        window.location.assign(handoff);
      }
    },
    onRefused: (reason) => {
      busy.value = false;
      status.value = '';
      refusal.value = reason ?? `${props.service.label} did not connect.`;
      requestId = newRequestId();
    },
    onUncertain: () => {
      busy.value = false;
      status.value = 'The journal did not answer; press Connect again to go on with the same connection.';
    },
  });
}
</script>

<template>
  <div class="flex flex-col gap-2" data-integration-connect>
    <template v-if="service.supportsSelfHosting">
        <label class="flex items-center gap-2 text-small text-text-2">
          <input v-model="selfHosted" type="checkbox" :disabled="busy" />Self-hosted
        </label>
    </template>
    <template v-if="service.supportsSelfHosting && selfHosted">
        <label class="flex flex-col gap-1 text-small text-text-2">
          Service web address
          <input
            v-model="address"
            class="rounded-md border border-line bg-surface px-2 py-1 text-body text-text"
            type="url"
            inputmode="url"
            placeholder="https://git.example.com"
            :disabled="busy"
          />
        </label>
    </template>
    <div>
      <Button
        variant="primary"
        :disabled="busy || !service.actions.includes('connect') || (selfHosted && address.trim() === '')"
        :aria-busy="busy"
        data-integration-action="connect"
        @click="connect"
      >
        {{ refusal ? 'Try again' : `Connect ${service.label}` }}
      </Button>
    </div>
    <template v-if="!service.isRoundTripRecorded">
        <p class="m-0 text-small text-text-3">
          Connect opens once a real connection to {{ service.label }} has been recorded.
        </p>
    </template>
    <template v-else-if="!service.isCallbackReady">
        <p class="m-0 text-small text-text-3">
          Connect needs the address the service returns to; it is not set on this journal.
        </p>
    </template>
    <template v-if="status">
        <p class="m-0 text-small text-text-2" role="status">{{ status }}</p>
    </template>
    <template v-if="refusal">
        <p class="m-0 text-small text-danger" role="alert">{{ refusal }}</p>
    </template>
  </div>
</template>
