<script setup lang="ts">
import type { ArtifactHeadData, ArtifactLineData, SystemHeadData, SystemRulesData } from "@generated/types/artifacts";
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
}>();

defineOptions({
    inheritAttrs: false,
});
</script>

<template>
    <SystemShell :head="head" :line="line" :system-head="systemHead">
        <SystemRules :rules="rules" />
    </SystemShell>
</template>
