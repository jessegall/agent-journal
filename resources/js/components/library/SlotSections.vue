<script setup lang="ts">
import WindowHost from "@/components/framework/WindowHost.vue";
import type { SlotSectionData } from "@/generated/types/core";

/**
 * The sections other domains put in a page slot, each loaded through its own prop.
 */
defineProps<{ sections: SlotSectionData[] }>();
</script>

<template>
  <template v-for="section in sections" :key="section.propName">
    <WindowHost
      :prop-name="section.propName"
    />
  </template>
</template>
