<script setup lang="ts">
import { computed } from "vue";
import FoldedSection from "@components/display/FoldedSection.vue";
import EmptyState from "@components/feedback/EmptyState.vue";
import { translate } from "@shared/translate";
import type { ProjectQuestionType, ProjectReadRefusal } from "@generated/types/projects";
import { refusalWords } from "../refusalWords";

/**
 * Why a folder or file is not given, with a reason that is shut until a person opens it.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    refusal: ProjectReadRefusal;
    type: ProjectQuestionType;
    density?: "panel";
}>();

// ----------[ Computed ]----------

const words = computed(() => refusalWords(props.refusal, props.type));
</script>

<template>
    <EmptyState :title="words.title" :text="words.text" :icon="words.icon" :density="density">
        <template v-if="words.details" #default>
            <FoldedSection :title="translate('core.frontend.words.details')">
                <p class="m-0 px-6 pb-3 text-small wrap-anywhere" data-refusal-details>{{ words.details }}</p>
            </FoldedSection>
        </template>
        <template #actions>
            <slot name="actions" />
        </template>
    </EmptyState>
</template>
