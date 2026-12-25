<script setup lang="ts">
import { ref } from "vue";
import PageActionButton from "@components/button/PageActionButton.vue";
import SecondaryButton from "@components/button/SecondaryButton.vue";
import type { PageActionData } from "@generated/types/core";
import type { AddressQuestionData } from "@generated/types/journallinks";
import { useHostedActions } from "@shared/usePageActions";
import AddressQuestion from "./AddressQuestion.vue";

/**
 * The button of an action that changes or closes the address, which first asks when chats use it.
 */

// ----------[ Setup ]----------

defineOptions({ inheritAttrs: false });

const props = defineProps<{
    action: PageActionData;
    question: AddressQuestionData | null;
}>();

// ----------[ State ]----------

const isAsked = ref(false);

// ----------[ Composables ]----------

const { choose } = useHostedActions();

// ----------[ Methods ]----------

function confirm(): void {
    isAsked.value = false;
    choose(props.action);
}
</script>

<template>
    <template v-if="question">
        <SecondaryButton v-bind="$attrs" @click="isAsked = true">{{ action.label }}</SecondaryButton>
        <AddressQuestion :open="isAsked" :question="question" @close="isAsked = false" @confirm="confirm" />
    </template>
    <template v-else>
        <PageActionButton v-bind="$attrs" :action="action" size="normal" />
    </template>
</template>
