<script setup lang="ts">
import { nextTick, ref, useTemplateRef } from "vue";
import BaseButton from "@components/button/BaseButton.vue";
import { translate } from "@shared/translate";

/**
 * The number beside a slider. A press turns it into a field, where any number can be typed, also past the end of the
 * slider; Enter or leaving the field keeps it, and Escape leaves it as it was.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    label: string;
    text: string;
    written: string;
    isOver: boolean;
    disabled: boolean;
}>();

const emit = defineEmits<{
    typed: [text: string];
}>();

// ----------[ State ]----------

const isTyping = ref(false);
const words = ref("");
const field = useTemplateRef<HTMLInputElement>("field");

// ----------[ Methods ]----------

async function open(): Promise<void> {
    words.value = props.written;
    isTyping.value = true;

    await nextTick();
    field.value?.select();
}

function keep(): void {
    if (isTyping.value && words.value !== props.written) emit("typed", words.value);

    isTyping.value = false;
}
</script>

<template>
    <template v-if="!isTyping">
        <BaseButton
            class="-mr-1 h-5 rounded-md px-1 tabular-nums hover:bg-hover focus-visible:outline-2 focus-visible:outline-focus"
            :class="isOver ? 'text-tone-warn' : 'text-text'"
            :disabled="disabled"
            :aria-label="translate('core.frontend.pages.settings.resources.change', { label })"
            :title="translate('core.frontend.pages.settings.resources.change', { label })"
            data-resource-number
            @click="open"
        >
            {{ text }}
        </BaseButton>
    </template>
    <template v-else>
        <input
            ref="field"
            v-model="words"
            type="text"
            inputmode="decimal"
            class="-mr-1 h-5 w-16 rounded-md border border-border-3 bg-bg-2 px-1 text-right text-text tabular-nums outline-none focus-visible:border-focus"
            :aria-label="label"
            data-resource-field
            @blur="keep"
            @keydown.enter.prevent="keep"
            @keydown.esc.stop="isTyping = false"
        />
    </template>
</template>
