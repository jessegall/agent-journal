<script setup lang="ts">
import type {
    ArtifactHeadData,
    ArtifactLineData,
    SystemHeadData,
    SystemRulesData,
    SystemStandingData,
} from "@generated/types/artifacts";
import ArtifactHeader from "../../components/ArtifactHeader.vue";
import SystemRules from "../../components/system/SystemRules.vue";
import SystemShell from "../../components/system/SystemShell.vue";

/**
 * The rules of a design system.
 */

// ----------[ Setup ]----------

defineProps<{
    head: ArtifactHeadData;
    line: ArtifactLineData;
    systemHead: SystemHeadData;
    rules: SystemRulesData;
    standing: SystemStandingData;
}>();

defineOptions({
    inheritAttrs: false,
});
</script>

<template>
    <SystemShell :system-head="systemHead">
        <template #header><ArtifactHeader :head="head" :line="line" open="screens" /></template>
        <SystemRules :rules="rules" :standing="standing" />
    </SystemShell>
</template>
