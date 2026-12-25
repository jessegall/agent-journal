<script setup lang="ts">
import PrimaryButton from "@components/button/PrimaryButton.vue";
import SecondaryButton from "@components/button/SecondaryButton.vue";
import { useHostedActions } from "@shared/usePageActions";
import type { PageActionData } from "@generated/types/core";

/**
 * The answers a user can give, as buttons; the last one is the main one when there is one.
 */

// ----------[ Setup ]----------

defineProps<{
    answers: PageActionData[];
    hasMain?: boolean;
}>();

// ----------[ Composables ]----------

const { choose } = useHostedActions();
</script>

<template>
    <span class="flex flex-none items-center gap-2 max-sm:w-full max-sm:[&>*]:flex-1">
        <template v-for="(answer, index) in answers" :key="answer.label">
            <component
                :is="hasMain && index === answers.length - 1 ? PrimaryButton : SecondaryButton"
                size="small"
                data-repository-answer
                @click="choose(answer)"
            >
                {{ answer.label }}
            </component>
        </template>
    </span>
</template>
