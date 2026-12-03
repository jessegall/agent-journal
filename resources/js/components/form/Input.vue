<script setup lang="ts">
import { computed, useTemplateRef } from "vue";

/**
 * A one-line text input in the shared input look, md or sm, whose border turns to danger when invalid; `bare` drops the
 * box for an input inside another control. A parent holding it by ref can focus() it.
 */
const props = withDefaults(
    defineProps<{
        size?: "md" | "sm";
        invalid?: boolean;
        bare?: boolean;
        choice?: "checkbox" | "radio";
        checked?: boolean;
        file?: boolean;
    }>(),
    {
        size: "md",
        invalid: false,
        bare: false,
    },
);
const value = defineModel<string>({ default: "" });
const look = computed(() => {
    if (props.bare) {
        return "min-w-0 bg-transparent text-field text-text outline-none placeholder:text-text-4";
    }

    return ["input", props.size === "sm" ? "h-7 min-h-7 px-[9px]" : "h-7.5"];
});
const element = useTemplateRef<HTMLInputElement>("element");

defineOptions({ inheritAttrs: false });
const emit = defineEmits<{ files: [files: File[]] }>();

function takeFiles(event: Event): void {
    const input = event.currentTarget as HTMLInputElement;
    const files = Array.from(input.files ?? []);
    input.value = "";
    emit("files", files);
}

defineExpose({
    focus: (): void => element.value?.focus(),
    openFilePicker: (): void => element.value?.click(),
});
</script>

<template>
    <template v-if="file">
        <input ref="element" type="file" v-bind="$attrs" @change="takeFiles" />
    </template>
    <template v-else-if="choice">
        <input ref="element" :type="choice" :checked="checked" :aria-invalid="invalid || undefined" v-bind="$attrs" />
    </template>
    <template v-else>
        <input ref="element" v-model="value" :aria-invalid="invalid || undefined" :class="look" v-bind="$attrs" />
    </template>
</template>
