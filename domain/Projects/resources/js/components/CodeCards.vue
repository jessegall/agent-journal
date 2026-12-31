<script setup lang="ts">
import { useForm } from "@inertiajs/vue3";
import ActionCard from "@components/list/ActionCard.vue";
import type { NextStepData, SetupOptionData } from "@generated/types/core";
import { goToStep, postToStep } from "@shared/nextStep";
import { useDialog } from "@shared/useDialog";

/**
 * The cards of where the code is, in the setup and in the add project dialog: a card goes to its step, and one without a
 * step makes an empty project at once.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    options: SetupOptionData[];
    label: string;
    createHref: string;
    createdStep: NextStepData;
    emptyProjectName: string;
}>();

// ----------[ State ]----------

const creation = useForm({ name: "" });

// ----------[ Composables ]----------

const dialog = useDialog();

// ----------[ Methods ]----------

function choose(option: SetupOptionData): void {
    if (option.href || option.dialog) {
        goToStep(option);
        return;
    }

    creation.name = props.emptyProjectName;
    postToStep(creation, props.createHref, props.createdStep, { onSuccess: () => dialog.close() });
}
</script>

<template>
    <nav class="flex gap-3 max-[760px]:flex-col" :aria-label="label" data-code-cards>
        <template v-for="option in options" :key="option.choice">
            <ActionCard
                stacked
                :icon="option.icon"
                :title="option.title"
                :line="option.line"
                :disabled="creation.processing"
                :data-setup-option="option.choice"
                @click="choose(option)"
            />
        </template>
    </nav>
</template>
