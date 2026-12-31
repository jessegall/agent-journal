<script setup lang="ts">
import type { ArtifactHeadData, ArtifactLineData, SystemHeadData, SystemStylesData } from "@generated/types/artifacts";
import ArtifactHeader from "../../components/ArtifactHeader.vue";
import SystemStyles from "../../components/system/SystemStyles.vue";
import SystemShell from "../../components/system/SystemShell.vue";

/**
 * The colours, type and shape of a design system.
 */

// ----------[ Setup ]----------

defineProps<{
    head: ArtifactHeadData;
    line: ArtifactLineData;
    systemHead: SystemHeadData;
    styles: SystemStylesData;
}>();

defineOptions({
    inheritAttrs: false,
});
</script>

<template>
    <SystemShell :system-head="systemHead">
        <template #header><ArtifactHeader :head="head" :line="line" open="screens" /></template>
        <SystemStyles :styles="styles" />
    </SystemShell>
</template>
