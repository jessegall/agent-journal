<script setup lang="ts">
import { ref } from "vue";
import PageActionButton from "@components/button/PageActionButton.vue";
import SecondaryButton from "@components/button/SecondaryButton.vue";
import type { PageActionData } from "@generated/types/core";
import type { AddressQuestionData } from "@generated/types/journallinks";
import { useHostedActions } from "@shared/usePageActions";
import AddressQuestion from "./AddressQuestion.vue";

/**
 * The button of an action that changes or closes the address, which is confirmed first when chats use it.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    action: PageActionData;
    question: AddressQuestionData | null;
}>();

defineOptions({
    inheritAttrs: false,
});

// ----------[ State ]----------

const isOpen = ref(false);

// ----------[ Composables ]----------

const { choose } = useHostedActions();

// ----------[ Methods ]----------

function confirm(): void {
    isOpen.value = false;
    choose(props.action);
}
</script>

<template>
    <template v-if="question">
        <SecondaryButton v-bind="$attrs" @click="isOpen = true">{{ action.label }}</SecondaryButton>
        <AddressQuestion :open="isOpen" :question="question" @close="isOpen = false" @confirm="confirm" />
    </template>
    <template v-else>
        <PageActionButton v-bind="$attrs" :action="action" size="normal" />
    </template>
</template>
