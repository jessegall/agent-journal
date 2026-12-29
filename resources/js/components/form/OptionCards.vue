<script setup lang="ts" generic="TValue extends string">
import OptionCard from "@components/form/OptionCard.vue";
import { radioGroupChoice } from "@/composables/radioGroupKeys";
import { nextTick, ref } from "vue";

/**
 * A radio group of option cards: a click or an arrow key chooses a card, and Enter or a double click confirms the
 * chosen one. Nothing is chosen until the user chooses.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    label: string;
    options: readonly {
        value: TValue;
        title: string;
        line: string;
    }[];
    isDot?: boolean;
}>();

defineSlots<{
    icon?: (props: { value: TValue }) => unknown;
}>();

const emit = defineEmits<{
    confirm: [value: TValue];
}>();

const selected = defineModel<TValue | null>({ required: true });

// ----------[ State ]----------

const group = ref<HTMLElement | null>(null);

// ----------[ Methods ]----------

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

function isTabStop(value: TValue, index: number): boolean {
    return selected.value === null ? index === 0 : selected.value === value;
}
</script>

<template>
    <div ref="group" role="radiogroup" :aria-label="label" class="-mx-2 flex flex-col" @keydown="moveBy">
        <template v-for="(option, index) in options" :key="option.value">
            <OptionCard
                :title="option.title"
                :data-option="option.value"
                :line="option.line"
                :is-chosen="selected === option.value"
                :is-dot="isDot"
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
            </OptionCard>
        </template>
    </div>
</template>
