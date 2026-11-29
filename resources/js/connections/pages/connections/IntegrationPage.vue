<script setup lang="ts">
import type { IntegrationPageData } from '@generated/types/connections';
import ListReaderLayout from '@library/ListReaderLayout';
import PageHeader from '@library/PageHeader';
import { computed, ref } from 'vue';
import IntegrationDetail from './partials/IntegrationDetail.vue';
import IntegrationServiceRow from './partials/IntegrationServiceRow.vue';

/**
 * The Integrations page as Home v6 draws it: the services the journal connects to in a list, each with its mark and
 * whether it is connected and as whom, and the chosen one in the reader with what it lets the journal do and the
 * actions the server allows (steps 36 and 37).
 */
const props = defineProps<{ data: IntegrationPageData }>();

const chosen = ref(props.data.services[0]?.key ?? '');
const service = computed(() => props.data.services.find((each) => each.key === chosen.value));
const accountsOf = (provider: string) => props.data.accounts.rows.filter((account) => account.provider === provider);
const attemptsOf = (provider: string) => props.data.attempts.filter((attempt) => attempt.provider === provider);
const connectedCount = computed(() => props.data.accounts.rows.filter((account) => account.status === 'active').length);
</script>

<template>
  <ListReaderLayout data-integrations>
    <template #top>
      <PageHeader title="Integrations" :count="connectedCount" />
    </template>
    <template #list>
      <div role="listbox" aria-label="Services">
        <template v-for="each in data.services" :key="each.key">
            <IntegrationServiceRow
             
             
              :service="each"
              :accounts="accountsOf(each.key)"
              :selected="each.key === chosen"
              @choose="chosen = each.key"
            />
        </template>
      </div>
    </template>
    <template #reader>
      <template v-if="service">
          <IntegrationDetail
           
            :service="service"
            :accounts="accountsOf(service.key)"
            :attempts="attemptsOf(service.key)"
          />
      </template>
    </template>
  </ListReaderLayout>
</template>
