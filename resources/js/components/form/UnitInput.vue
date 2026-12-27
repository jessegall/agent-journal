<script setup lang="ts">
import { useTemplateRef } from "vue";
import Input from "@components/form/Input.vue";

/**
 * An input in the shared input look with its unit in a quiet addon at the right end, behind a thin divider, so inputs
 * of different units keep one width and line up: 180 px, or 240 px when wide for text. On a phone a long unit makes it
 * wider, so a number of five digits always fits. Attributes such as a placeholder and listeners go to the input itself; a
 * parent holding it by ref can focus() it.
 */

// ----------[ Setup ]----------

defineProps<{
    unit: string;
    label: string;
    invalid?: boolean;
    wide?: boolean;
}>();

defineOptions({
    inheritAttrs: false,
});

const value = defineModel<string>({ default: "" });

// ----------[ State ]----------

const input = useTemplateRef<InstanceType<typeof Input>>("input");

// ----------[ Exports ]----------

defineExpose({
    focus: (): void => input.value?.focus(),
});
</script>

<template>
    <div
        class="input flex h-7.5 items-stretch overflow-hidden px-0 focus-within:outline-2 focus-within:outline-offset-1 focus-within:outline-focus aria-invalid:focus-within:outline-danger"
        :class="wide ? 'w-60 max-sm:w-45' : 'w-45 max-sm:w-auto max-sm:min-w-32'"
        :aria-invalid="invalid || undefined"
        data-unit-input
    >
        <Input
            ref="input"
            v-model="value"
            v-bind="$attrs"
            bare
            :aria-label="label"
            :invalid="invalid"
            class="w-0 min-w-16 flex-1 px-2.5 tabular-nums"
        />
        <span
            class="flex flex-none items-center border-l border-border-2 bg-raised px-2.5 text-small whitespace-nowrap text-text-3"
            data-setting-unit
        >
            {{ unit }}
        </span>
    </div>
</template>
