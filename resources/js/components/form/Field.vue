<script setup lang="ts">
import { computed, useId, useTemplateRef } from "vue";
import FieldError from "@components/form/FieldError.vue";
import FieldHint from "@components/form/FieldHint.vue";
import FieldLabel from "@components/form/FieldLabel.vue";
import Input from "@components/form/Input.vue";
import Textarea from "@components/form/Textarea.vue";
import { hasCommandKey } from "@shared/hasCommandKey";

/**
 * Typed input: its label above, an Input, a Textarea or the slot's control, and the hint and error below. A code field
 * is never filled in by the browser, a secret field hides what is typed, and Enter (with Command or Control in a
 * textarea) emits submit. A parent holding it by ref can focus() its input.
 */
const props = withDefaults(
    defineProps<{
        id?: string;
        label: string;
        hint?: string;
        placeholder?: string;
        error?: string;
        size?: "md" | "sm";
        inline?: boolean;
        width?: number;
        multiline?: boolean;
        rows?: number;
        maxlength?: number;
        code?: boolean;
        secret?: boolean;
        email?: boolean;
        autocomplete?: string;
        disabled?: boolean;
        readonly?: boolean;
    }>(),
    {
        id: undefined,
        hint: undefined,
        placeholder: undefined,
        error: undefined,
        size: "md",
        width: undefined,
        multiline: false,
        rows: 3,
        maxlength: undefined,
        code: false,
        secret: false,
        email: false,
        autocomplete: "off",
        disabled: false,
        readonly: false,
    },
);

const value = defineModel<string>({ default: "" });
const emit = defineEmits<{ submit: [] }>();
const input = useTemplateRef<InstanceType<typeof Input>>("input");

defineExpose({ focus: (): void => input.value?.focus() });

const fallbackId = useId();
const inputId = computed(() => props.id ?? fallbackId);
const hintId = computed(() => `${inputId.value}-hint`);
const errorId = computed(() => `${inputId.value}-error`);
const describedBy = computed(
    () => [props.hint && hintId.value, props.error && errorId.value].filter(Boolean).join(" ") || undefined,
);
const invalid = computed(() => (props.error ? true : undefined));
const inputType = computed(() => {
    if (props.secret) return "password";

    return props.email ? "email" : "text";
});

/**
 * What the browser may fill in: nothing it keeps for a code, a new password for a secret unless the field asks for the
 * current one (signing in), else what the field asks for.
 */
const autocompleteValue = computed(() => {
    if (props.code) {
        return "one-time-code";
    }

    if (props.secret && props.autocomplete !== "current-password") {
        return "new-password";
    }

    return props.autocomplete;
});

function submitFromKeys(event: KeyboardEvent): void {
    if (event.key !== "Enter") {
        return;
    }

    const inForm = (event.target as HTMLInputElement).form !== null;
    const allowed = props.multiline ? hasCommandKey(event) : !inForm;

    if (allowed) {
        event.preventDefault();
        emit("submit");
    }
}
</script>

<template>
    <div
        :class="inline ? 'flex items-center gap-3' : 'flex flex-col'"
        :style="width ? { width: `${width}px` } : undefined"
    >
        <FieldLabel :for="inputId" :class="inline && 'w-16 shrink-0 text-small text-text-3'" data-field-label>{{
            label
        }}</FieldLabel>
        <slot :id="inputId" :described-by="describedBy" :invalid="invalid">
            <div class="relative flex">
                <template v-if="multiline">
                    <Textarea
                        :id="inputId"
                        v-model="value"
                        :rows="rows"
                        :placeholder="placeholder"
                        :maxlength="maxlength"
                        :disabled="disabled"
                        :readonly="readonly"
                        :aria-describedby="describedBy"
                        :invalid="invalid"
                        class="flex-1"
                        @keydown="submitFromKeys"
                    />
                </template>
                <template v-else>
                    <Input
                        ref="input"
                        :id="inputId"
                        v-model="value"
                        :type="inputType"
                        :placeholder="placeholder"
                        :size="size"
                        :maxlength="maxlength"
                        :disabled="disabled"
                        :readonly="readonly"
                        :autocomplete="autocompleteValue"
                        :spellcheck="code ? false : undefined"
                        :aria-describedby="describedBy"
                        :invalid="invalid"
                        class="flex-1"
                        :class="{
                            'font-mono tracking-[0.2em] uppercase': code,
                            'pr-20': $slots.end,
                        }"
                        @keydown="submitFromKeys"
                    />
                </template>
                <template v-if="$slots.end">
                    <span class="absolute inset-y-0 right-1 flex items-center"><slot name="end" /></span>
                </template>
            </div>
        </slot>
        <template v-if="hint">
            <FieldHint :id="hintId">{{ hint }}</FieldHint>
        </template>
        <template v-if="error">
            <FieldError :id="errorId">{{ error }}</FieldError>
        </template>
    </div>
</template>
