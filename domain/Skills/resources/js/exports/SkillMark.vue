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
    <div class="px-4 py-3" data-skill-mark>
        <p v-if="content.reason" class="mt-0 mb-2 text-small text-text-3" data-skill-mark-reason>
            {{ content.reason }}
        </p>
        <RichText :html="content.html" />
    </div>
</template>
