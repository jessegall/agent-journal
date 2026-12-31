<script setup lang="ts">
import { computed } from "vue";
import EditorDetails from "@components/editor/EditorDetails.vue";
import type { EditorDetailData, EditorTextData, TriggerFormData } from "@generated/types/core";
import type { SkillTriggersData, TriggerPluralData } from "@generated/types/skills";
import TriggerList from "../trigger/TriggerList.vue";

/**
 * Beside a skill's text: when to read it, what brings it up, and its facts.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    details: EditorDetailData[];
    text: EditorTextData;
    triggers: SkillTriggersData;
    triggerForms?: TriggerFormData[];
    triggerPlurals?: TriggerPluralData[];
}>();

defineOptions({
    inheritAttrs: false,
});

// ----------[ Computed ]----------

const description = computed(() => props.details.filter((detail) => detail.name === "description"));
const facts = computed(() => props.details.filter((detail) => detail.name !== "description"));
</script>

<template>
    <div class="flex flex-col" data-skill-details>
        <EditorDetails :details="description" :text="text" />
        <TriggerList :triggers="triggers" :forms="triggerForms" :plurals="triggerPlurals" />
        <EditorDetails :details="facts" :text="text" />
    </div>
</template>
