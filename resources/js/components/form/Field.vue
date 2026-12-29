<script setup lang="ts">
import { computed, useId, useTemplateRef } from "vue";
import SkeletonBar from "@components/feedback/SkeletonBar.vue";
import FieldNote from "@components/form/FieldNote.vue";
import FieldLabel from "@components/form/FieldLabel.vue";
import Input from "@components/form/Input.vue";
import Textarea from "@components/form/Textarea.vue";
import { hasCommandKey } from "@shared/hasCommandKey";

/**
 * Typed input: its label above with an aside at its end, an Input, a Textarea or the slot's control, and the hint and error below. A code field
 * is never filled in by the browser, a secret field hides what is typed, a bar stands in an awaited one until its words
 * come, and Enter (with Command or Control in a textarea) emits submit. A parent holding it by ref can focus() its input.
 */

// ----------[ Setup ]----------

const props = withDefaults(
    defineProps<{
        id?: string;
        label: string;
        hint?: string | null;
        placeholder?: string;
        error?: string;
        size?: "lg" | "md" | "sm";
        isLabelHidden?: boolean;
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
        isAwaited?: boolean;
    }>(),
    {
        id: undefined,
        hint: undefined,
        placeholder: undefined,
        error: undefined,
        size: "md",
        isLabelHidden: false,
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
        isAwaited: false,
    },
);

const emit = defineEmits<{
    submit: [];
}>();

const value = defineModel<string>({ default: "" });

// ----------[ State ]----------

const input = useTemplateRef<InstanceType<typeof Input>>("input");

// ----------[ Composables ]----------

const fallbackId = useId();

// ----------[ Computed ]----------

const inputId = computed(() => props.id ?? fallbackId);
const hintId = computed(() => `${inputId.value}-hint`);
const errorId = computed(() => `${inputId.value}-error`);

const describedBy = computed(
    () => [props.hint && hintId.value, props.error && errorId.value].filter(Boolean).join(" ") || undefined,
);

const invalid = computed(() => (props.error ? true : undefined));
const labelLook = computed(() => labelLookOf(props.isLabelHidden, props.inline));

const inputType = computed(() => {
    if (props.secret) return "password";

    return props.email ? "email" : "text";
});

const autocompleteValue = computed(() => {
    if (props.code) {
        return "one-time-code";
    }

    if (props.secret && props.autocomplete !== "current-password") {
        return "new-password";
    }

    return props.autocomplete;
});

// ----------[ Methods ]----------

function labelLookOf(isHidden: boolean, isInline: boolean): string | undefined {
    if (isHidden) return "sr-only";

    return isInline ? "w-16 shrink-0 text-small text-text-3" : undefined;
}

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

// ----------[ Exports ]----------

defineExpose({
    focus: (): void => input.value?.focus(),
});
</script>

<template>
    <div
        :class="inline ? 'flex items-center gap-3' : 'flex flex-col'"
        :style="width ? { width: `${width}px` } : undefined"
    >
        <div class="flex items-center gap-2">
            <FieldLabel :for="inputId" :class="labelLook" class="min-w-0 flex-1" data-field-label>
                {{ label }}
            </FieldLabel>
            <slot name="aside" />
        </div>
        <slot :id="inputId" :described-by="describedBy" :invalid="invalid">
            <div class="relative flex">
                <template v-if="multiline">
                    <Textarea
                        :id="inputId"
                        v-model="value"
                        :rows="rows"
                        :placeholder="isAwaited ? undefined : placeholder"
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
                        :placeholder="isAwaited ? undefined : placeholder"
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
                            'pr-24': $slots.end,
                        }"
                        @keydown="submitFromKeys"
                    />
                </template>
                <template v-if="isAwaited">
                    <SkeletonBar class="pointer-events-none absolute top-3.75 left-3 w-2/5" />
                </template>
                <template v-if="$slots.end">
                    <span class="absolute inset-y-0 right-1 flex items-center"><slot name="end" /></span>
                </template>
            </div>
        </slot>
        <template v-if="hint">
            <FieldNote tone="hint" :id="hintId">{{ hint }}</FieldNote>
        </template>
        <template v-if="error">
            <FieldNote tone="error" :id="errorId">{{ error }}</FieldNote>
        </template>
    </div>
</template>
