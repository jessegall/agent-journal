<script setup lang="ts">
import type { IntegrationPageData } from '@generated/types/connections';
import PageHeader from '@library/PageHeader';

/**
 * The Integrations page while integrations are being built: one card per service its modules declare, with where it
 * connects and what it asks for. Connecting comes with the connection phases.
 */
defineProps<{ data: IntegrationPageData }>();
</script>

<template>
  <section class="flex flex-col gap-3 p-4" data-integrations>
    <PageHeader title="Integrations" />
    <template v-for="service in data.services" :key="service.key">
      <article class="rounded-card border border-line p-3" :data-integration="service.key">
        <h3 class="m-0 text-body font-medium text-text">{{ service.label }}</h3>
        <p class="m-0 text-small text-text-3">
          {{ service.defaultBase }}{{ service.supportsSelfHosting ? ' · also self-hosted' : '' }}
        </p>
        <p class="m-0 text-small text-text-3">{{ service.capabilities.join(', ') }}</p>
      </article>
    </template>
  </section>
</template>
