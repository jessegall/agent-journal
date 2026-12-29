<script setup lang="ts">
import { updateProfileLimits } from "@generated/types/profiles";

/**
 * A text of a profile that reads as plain words until it is pointed at or written in; a title is one line, in large
 * letters.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    label: string;
    isTitle?: boolean;
    isRefused?: boolean;
    placeholder?: string;
    maxlength?: number;
}>();

const words = defineModel<string>({ required: true });

// ----------[ Methods ]----------

function keepOneLine(event: KeyboardEvent): void {
    if (props.isTitle) event.preventDefault();
}
</script>

<template>
    <textarea
        v-model="words"
        rows="1"
        :aria-label="label"
        :maxlength="maxlength ?? (isTitle ? updateProfileLimits.name : undefined)"
        :placeholder="placeholder"
        :aria-invalid="isRefused || undefined"
        class="field-sizing-content resize-none rounded-control border border-transparent bg-transparent px-2 py-1 text-text outline-none placeholder:text-text-4 hover:bg-hover focus:border-border-3 focus:bg-bg-2 aria-invalid:border-danger"
        :class="isTitle ? 'text-[22px] font-semibold' : 'text-field text-text-2'"
        @keydown.enter="keepOneLine"
    />
</template>
