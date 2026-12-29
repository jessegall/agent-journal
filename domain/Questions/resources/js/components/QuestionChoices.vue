<script setup lang="ts">
import { useId } from "vue";
import type { QuestionChoiceData } from "@generated/types/questions";

/**
 * The answers a question offers, one below the other, each with what it means: one can be chosen, or several. A locked
 * list only shows which were chosen.
 */

// ----------[ Setup ]----------

defineProps<{
    label: string;
    choices: readonly QuestionChoiceData[];
    takesSeveral: boolean;
    isLocked?: boolean;
}>();

const chosen = defineModel<string[]>({ required: true });

// ----------[ Composables ]----------

const NAME = useId();

// ----------[ Methods ]----------

function choose(label: string, isChosen: boolean, takesSeveral: boolean): void {
    if (!takesSeveral) chosen.value = [label];
    else if (isChosen) chosen.value = [...chosen.value, label];
    else chosen.value = chosen.value.filter((other) => other !== label);
}
</script>

<template>
    <div
        :role="takesSeveral ? 'group' : 'radiogroup'"
        :aria-label="label"
        class="flex flex-col overflow-hidden rounded-control border border-line-2 bg-surface"
    >
        <template v-for="choice in choices" :key="choice.label">
            <label
                class="flex items-start gap-2.5 border-b border-line px-3 py-2 @max-[480px]:py-2.5 last:border-b-0 has-focus-visible:outline-2 has-focus-visible:-outline-offset-2 has-focus-visible:outline-focus"
                :class="{ 'bg-hover': chosen.includes(choice.label), 'cursor-pointer hover:bg-hover': !isLocked }"
                :data-question-choice="choice.label"
            >
                <input
                    :type="takesSeveral ? 'checkbox' : 'radio'"
                    :name="NAME"
                    :checked="chosen.includes(choice.label)"
                    :disabled="isLocked"
                    class="mt-0.75 size-3.75 flex-none accent-brand outline-none"
                    @change="choose(choice.label, ($event.target as HTMLInputElement).checked, takesSeveral)"
                />
                <span class="min-w-0 flex-1">
                    <span class="block text-body break-words text-text">{{ choice.label }}</span>
                    <template v-if="choice.note">
                        <span class="block text-small break-words text-text-3">{{ choice.note }}</span>
                    </template>
                </span>
            </label>
        </template>
    </div>
</template>
