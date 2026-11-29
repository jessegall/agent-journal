<script setup lang="ts">
import type { IntegrationAccountData } from '@library/CoreTypes';
import type { IntegrationServiceData } from '@generated/types/connections';
import ListRow from '@library/ListRow';
import IntegrationMark from './IntegrationMark.vue';

/**
 * One service in the Integrations list: its mark and name, as whom it is connected or what it lets the journal do,
 * and a Connected dot once one of the owner's accounts there is in use (Home v6 step 36).
 */
const props = defineProps<{
  service: IntegrationServiceData;
  accounts: IntegrationAccountData[];
  selected: boolean;
}>();

defineEmits<{ choose: [] }>();

const connected = () => props.accounts.find((account) => account.status === 'active');
</script>

<template>
  <ListRow variant="two" :selected="selected" option :data-integration="service.key" @click="$emit('choose')">
    <template #lead>
      <IntegrationMark :provider="service.key" :label="service.label" />
    </template>
    <template #title>{{ service.label }}</template>
    <template #subline>
      {{ connected() ? `Connected as ${connected()?.label}` : (service.abilities[0] ?? service.defaultBase) }}
    </template>
    <template #trail>
      <template v-if="connected()">
          <span class="flex items-center gap-1 text-small text-text-2">
            <span class="h-2 w-2 rounded-full bg-success" aria-hidden="true" />Connected
          </span>
      </template>
    </template>
  </ListRow>
</template>
