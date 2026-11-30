<script setup lang="ts">
import { Link } from "@inertiajs/vue3";

/**
 * First, Previous, the page it is on, Next and Last under a paged list; it shows nothing for a list of one page.
 */
const props = withDefaults(defineProps<{ page: number; lastPage: number; parameter?: string }>(), {
  parameter: "page",
});

function hrefOf(page: number): string {
  const url = new URL(window.location.href);
  url.searchParams.set(props.parameter, String(page));

  return `${url.pathname}${url.search}`;
}

const steps = [
  { label: "First", page: () => 1, isOpen: () => props.page > 1 },
  { label: "Previous", page: () => props.page - 1, isOpen: () => props.page > 1 },
] as const;
const forward = [
  { label: "Next", page: () => props.page + 1, isOpen: () => props.page < props.lastPage },
  { label: "Last", page: () => props.lastPage, isOpen: () => props.page < props.lastPage },
] as const;
</script>

<template>
  <template v-if="lastPage > 1">
    <nav class="flex items-center gap-3 px-4 py-3 text-small" aria-label="Pages" data-list-pager>
      <template v-for="step in steps" :key="step.label">
        <template v-if="step.isOpen()">
          <Link :href="hrefOf(step.page())" preserve-scroll class="text-text-2 hover:text-text">{{ step.label }}</Link>
        </template>
        <template v-else>
          <span class="text-text-3" aria-disabled="true">{{ step.label }}</span>
        </template>
      </template>
      <span class="text-text-3" data-list-pager-position>Page {{ page }} of {{ lastPage }}</span>
      <template v-for="step in forward" :key="step.label">
        <template v-if="step.isOpen()">
          <Link :href="hrefOf(step.page())" preserve-scroll class="text-text-2 hover:text-text">{{ step.label }}</Link>
        </template>
        <template v-else>
          <span class="text-text-3" aria-disabled="true">{{ step.label }}</span>
        </template>
      </template>
    </nav>
  </template>
</template>
