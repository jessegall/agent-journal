<script setup lang="ts">
import type { ArtifactHeadData, ArtifactLineData, SystemHeadData, SystemListingData } from "@generated/types/artifacts";
import ArtifactHeader from "../../components/ArtifactHeader.vue";
import SystemComponents from "../../components/system/SystemComponents.vue";
import SystemShell from "../../components/system/SystemShell.vue";

/**
 * The components of a design system.
 */

// ----------[ Setup ]----------

defineProps<{
    head: ArtifactHeadData;
    line: ArtifactLineData;
    systemHead: SystemHeadData;
    listing: SystemListingData;
}>();

defineOptions({
    inheritAttrs: false,
});
</script>

<template>
    <SystemShell :system-head="systemHead">
        <template #header><ArtifactHeader :head="head" :line="line" open="screens" /></template>
        <SystemComponents :listing="listing" />
    </SystemShell>
</template>
