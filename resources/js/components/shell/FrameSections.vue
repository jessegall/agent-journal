<script setup lang="ts">
import { computed } from "vue";
import { usePage } from "@inertiajs/vue3";
import { sectionsFor } from "@layouts/domainSections";
import type { ShellData } from "@/generated/types/all";

/**
 * The parts installed domains add to the frame around every page, such as windows that stay with you.
 */

// ----------[ Composables ]----------

const page = usePage<{ shell?: ShellData }>();

// ----------[ Computed ]----------

const sections = computed(() => sectionsFor("frame", page.props.shell?.menuOwners ?? []));
</script>

<template>
    <template v-for="(section, index) in sections" :key="index"><component :is="section" /></template>
</template>
