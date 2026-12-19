<script setup lang="ts">
import ReaderLines from "@components/reader/ReaderLines.vue";
import DialogPageContent from "@components/dialog/DialogPageContent.vue";
import type { AgentProjectsData } from "@generated/types/projects";

/**
 * The projects of an agent: those it has, each with Remove, and then every other project with Add.
 */

// ----------[ Setup ]----------

defineProps<{
    agentProjects: AgentProjectsData;
}>();

defineOptions({
    inheritAttrs: false,
});
</script>

<template>
    <DialogPageContent :line="agentProjects.line" :close-label="agentProjects.closeLabel" data-agent-projects>
        <ReaderLines class="px-4" :lines="agentProjects.projects" />
    </DialogPageContent>
</template>
