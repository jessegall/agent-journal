<script setup lang="ts">
import { computed, useTemplateRef } from "vue";

/**
 * A one-line text input in the shared input look, lg, md or sm, or the hidden input files are picked with, whose border turns to danger when invalid; `bare` drops the
 * box for an input inside another control. A parent holding it by ref can focus() it.
 */

// ----------[ Setup ]----------

const props = withDefaults(
    defineProps<{
        size?: "lg" | "md" | "sm";
        invalid?: boolean;
        bare?: boolean;
        file?: boolean;
    }>(),
    {
        size: "md",
        invalid: false,
        bare: false,
    },
);

defineOptions({
    inheritAttrs: false,
});

const emit = defineEmits<{
    files: [files: File[]];
}>();

const value = defineModel<string>({ default: "" });

const SIZES: Record<"lg" | "md" | "sm", string> = {
    lg: "h-10 text-[15px]",
    md: "h-7.5",
    sm: "h-7 min-h-7 px-[9px]",
};

// ----------[ State ]----------

const element = useTemplateRef<HTMLInputElement>("element");

// ----------[ Computed ]----------

const look = computed(() => {
    if (props.bare) {
        return "min-w-0 bg-transparent text-field text-text outline-none placeholder:text-text-4";
    }

    return ["input", SIZES[props.size]];
});

// ----------[ Methods ]----------

function takeFiles(event: Event): void {
    const input = event.currentTarget as HTMLInputElement;
    const files = Array.from(input.files ?? []);
    input.value = "";
    emit("files", files);
}

// ----------[ Exports ]----------

defineExpose({
    focus: (): void => element.value?.focus(),
    openFilePicker: (): void => element.value?.click(),
});
</script>

<template>
    <template v-if="file">
        <input ref="element" type="file" v-bind="$attrs" @change="takeFiles" />
    </template>
    <template v-else>
        <input ref="element" v-model="value" :aria-invalid="invalid || undefined" :class="look" v-bind="$attrs" />
    </template>
</template>
