<script setup lang="ts">
import type { PluginRecordData } from "@generated/types/plugins";
import PluginChecks from "./PluginChecks.vue";
import PluginDetails from "./PluginDetails.vue";
import PluginRights from "./PluginRights.vue";
import PluginSkills from "./PluginSkills.vue";
import PluginTools from "./PluginTools.vue";

/**
 * What a release of a plugin brings: its rights, checks, skills, tools and facts.
 */

// ----------[ Setup ]----------

defineProps<{
    contents: PluginRecordData["contents"];
}>();
</script>

<template>
    <PluginRights :rights="contents.rights" />
    <PluginChecks :checks="contents.checks" />
    <PluginSkills :skills="contents.skills" />
    <PluginTools :tools="contents.tools" />
    <PluginDetails :details="contents.details" />
</template>
