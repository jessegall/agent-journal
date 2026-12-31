<script setup lang="ts">
import { useForm } from "@inertiajs/vue3";
import { onMounted, useTemplateRef } from "vue";
import PrimaryButton from "@components/button/PrimaryButton.vue";
import Textarea from "@components/form/Textarea.vue";

/**
 * The field of a comment or answer, sent by its button, Cmd or Ctrl with Enter, or where set by Enter alone. What could
 * not be sent stays, with the reason below. A lean field is one line with no button until there are words. Where the
 * caller holds it back, it sends once the caller calls on it.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    href: string;
    placeholder: string;
    submit: string;
    values?: Record<string, string | number | null>;
    startsWriting?: boolean;
    isLean?: boolean;
    sendsOnEnter?: boolean;
    holdsFor?: (send: () => void) => boolean;
}>();

defineSlots<{
    default?: () => unknown;
}>();

const emit = defineEmits<{
    sent: [];
}>();

const text = defineModel<string>({ default: "" });

// ----------[ State ]----------

const field = useTemplateRef<InstanceType<typeof Textarea>>("field");

const form = useForm({
    text: "",
});

// ----------[ Lifecycle ]----------

onMounted(() => {
    if (props.startsWriting) focus();
});

// ----------[ Methods ]----------

function focus(): void {
    field.value?.element?.focus({ preventScroll: true });
}

function sendOnEnter(event: KeyboardEvent): void {
    if (!props.sendsOnEnter || event.isComposing) return;

    event.preventDefault();
    send();
}

function send(): void {
    if (text.value.trim() === "") return focus();
    if (form.processing || props.holdsFor?.(post)) return;

    post();
}

function post(): void {
    form.transform(() => ({ ...props.values, text: text.value })).post(props.href, {
        async: true,
        preserveState: true,
        preserveScroll: true,
        onSuccess: () => {
            text.value = "";
            emit("sent");
        },
    });
}

// ----------[ Exports ]----------

defineExpose({
    focus,
});
</script>

<template>
    <form class="grid gap-2" data-comment-field @submit.prevent="send">
        <Textarea
            ref="field"
            v-model="text"
            :rows="2"
            class="resize-none! pointer-coarse:text-[16px]"
            :class="isLean ? 'field-sizing-content min-h-9.5! focus:min-h-16! pointer-coarse:min-h-11!' : 'min-h-14!'"
            :placeholder="placeholder"
            :aria-label="placeholder"
            :invalid="Boolean(form.errors.text)"
            @keydown.enter.exact="sendOnEnter"
            @keydown.enter.meta.prevent="send"
            @keydown.enter.ctrl.prevent="send"
        />
        <template v-if="form.errors.text">
            <p role="alert" class="text-small text-danger">{{ form.errors.text }}</p>
        </template>
        <div class="flex min-h-6 items-center justify-end gap-1">
            <slot />
            <template v-if="!isLean || text.trim() !== ''">
                <PrimaryButton
                    type="submit"
                    size="small"
                    class="pointer-coarse:h-10 pointer-coarse:px-3.5"
                    :pending="form.processing"
                >
                    {{ submit }}
                </PrimaryButton>
            </template>
        </div>
    </form>
</template>
