<script setup lang="ts">
import type {
    ArtifactHeadData,
    ArtifactLineData,
    SystemHeadData,
    SystemComponentData,
} from "@generated/types/artifacts";
import ArtifactHeader from "../../components/ArtifactHeader.vue";
import SystemComponent from "../../components/system/SystemComponent.vue";
import SystemShell from "../../components/system/SystemShell.vue";

/**
 * One component of a design system.
 */

// ----------[ Setup ]----------

defineProps<{
    head: ArtifactHeadData;
    line: ArtifactLineData;
    systemHead: SystemHeadData;
    detail: SystemComponentData;
}>();

defineOptions({
    inheritAttrs: false,
});
</script>

<template>
    <SystemShell :system-head="systemHead">
        <template #header><ArtifactHeader :head="head" :line="line" open="screens" /></template>
        <SystemComponent :key="detail.name" :detail="detail" />
    </SystemShell>
</template>
