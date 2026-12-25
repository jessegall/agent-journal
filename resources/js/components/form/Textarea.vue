<script setup lang="ts">
import { computed, useTemplateRef } from "vue";

/**
 * A multi-line text input in the shared input look: at least 70 px high and resizable vertically. `bare` drops the
 * box and the resize handle for the composer and the comment bar, in field size or, for the composer, body size. One
 * that `grows` is as high as its text, up to 170 px, then scrolls; in the size of the text around it, `inherit`, it
 * never scrolls. A parent that holds it by ref can focus() it.
 */

// ----------[ Setup ]----------

const SIZE_CLASSES = { field: "text-field", body: "text-body leading-[1.45]", inherit: "" };

const props = withDefaults(
    defineProps<{
        rows?: number;
        invalid?: boolean;
        bare?: boolean;
        size?: "field" | "body" | "inherit";
        grows?: boolean;
    }>(),
    {
        rows: 3,
        invalid: false,
        bare: false,
        size: "field",
        grows: false,
    },
);

const value = defineModel<string>({ default: "" });

// ----------[ State ]----------

const element = useTemplateRef<HTMLTextAreaElement>("element");

// ----------[ Computed ]----------

const look = computed(() => {
    if (!props.bare) {
        return "input min-h-17.5 resize-y";
    }

    return [
        "min-w-0 resize-none bg-transparent text-text outline-none placeholder:text-text-4",
        SIZE_CLASSES[props.size],
        props.grows && "field-sizing-content",
        props.grows && props.size !== "inherit" && "max-h-42.5",
    ];
});

// ----------[ Exports ]----------

defineExpose({
    focus: (): void => element.value?.focus(),
    element,
});
</script>

<template>
    <textarea ref="element" v-model="value" :rows="rows" :aria-invalid="invalid || undefined" :class="look" />
</template>
