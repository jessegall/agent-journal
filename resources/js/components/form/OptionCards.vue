<script setup lang="ts" generic="TValue extends string">
import OptionCard from "@components/form/OptionCard.vue";
import { radioGroupChoice } from "@/composables/radioGroupKeys";
import { nextTick, ref } from "vue";

/**
 * A radio group of option cards: a click or an arrow key chooses a card, and Enter or a double click confirms the
 * chosen one. Nothing is chosen until the user chooses.
 */
const props = defineProps<{
    label: string;
    options: readonly {
        value: TValue;
        title: string;
        aside: string;
        description: string;
        warning?: boolean;
    }[];
}>();

const selected = defineModel<TValue | null>({ required: true });

const emit = defineEmits<{
    confirm: [value: TValue];
}>();

defineSlots<{
    icon?: (props: { value: TValue }) => unknown;
    aside?: (props: { value: TValue; aside: string; warning: boolean }) => unknown;
}>();

const group = ref<HTMLElement | null>(null);

async function moveBy(event: KeyboardEvent): Promise<void> {
    const values = props.options.map((option) => option.value);
    const next = radioGroupChoice(event.key, values, selected.value);

    if (next === null) {
        return;
    }

    event.preventDefault();
    selected.value = next;
    await nextTick();
    group.value?.querySelectorAll<HTMLElement>('[role="radio"]')[values.indexOf(next)]?.focus();
}

/**
 * The card that takes the focus when the user tabs in: the chosen one, or the first while none is chosen.
 */
function isTabStop(value: TValue, index: number): boolean {
    return selected.value === null ? index === 0 : selected.value === value;
}
</script>

<template>
    <div ref="group" role="radiogroup" :aria-label="label" class="flex flex-col gap-2" @keydown="moveBy">
        <template v-for="(option, index) in options" :key="option.value">
            <OptionCard
                :title="option.title"
                :data-option="option.value"
                :aside="option.aside"
                :description="option.description"
                :is-chosen="selected === option.value"
                :is-tab-stop="isTabStop(option.value, index)"
                @choose="selected = option.value"
                @confirm="
                    selected = option.value;
                    emit('confirm', option.value);
                "
            >
                <template #icon>
                    <slot name="icon" :value="option.value" />
                </template>
                <template v-if="$slots.aside" #aside>
                    <slot name="aside" :value="option.value" :aside="option.aside" :warning="option.warning === true" />
                </template>
            </OptionCard>
        </template>
    </div>
</template>
