<script setup lang="ts">
import type {
    ArtifactHeadData,
    ArtifactLineData,
    SystemHeadData,
    SystemComponentData,
} from "@generated/types/artifacts";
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
    <SystemShell :head="head" :line="line" :system-head="systemHead">
        <SystemComponent :key="detail.name" :detail="detail" />
    </SystemShell>
</template>
