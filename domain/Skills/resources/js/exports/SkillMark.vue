<script setup lang="ts">
import RichText from "@components/text/RichText.vue";
import type { SkillMarkData } from "@generated/types/skills";

/**
 * The body of a skill as the agent was given it when it read the skill, in the dialog of the read's chat mark.
 */

// ----------[ Setup ]----------

defineProps<{
    content: SkillMarkData;
}>();
</script>

<template>
    <div class="max-h-80 overflow-y-auto px-4 py-3" data-skill-mark>
        <RichText :html="content.html" />
    </div>
</template>
