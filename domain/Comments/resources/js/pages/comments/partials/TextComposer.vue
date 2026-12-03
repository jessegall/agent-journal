<script setup lang="ts">
import Stack from "@components/layout/Stack.vue";
import Textarea from "@components/form/Textarea.vue";
import Button from "@components/button/Button.vue";
import FormErrors from "@components/form/FormErrors.vue";

/**
 * A text box with its send button, pending state and field errors. It knows nothing of what the text is for, so a
 * comment form and a chat can both use it. Its caller may hold the send back, such as while an earlier post is unknown.
 */
withDefaults(
    defineProps<{
        pending: boolean;
        errors: Record<string, string>;
        placeholder: string;
        sendLabel: string;
        sendDisabled?: boolean;
    }>(),
    { sendDisabled: false },
);

defineEmits<{ send: [] }>();

const text = defineModel<string>({ required: true });
</script>

<template>
    <Stack @submit.prevent="$emit('send')" as="form">
        <slot name="before" />
        <Textarea v-model="text" :rows="3" :placeholder="placeholder" />
        <div class="flex flex-wrap gap-2">
            <slot name="actions" />
            <Button type="submit" variant="primary" :pending="pending" :disabled="pending || sendDisabled">{{
                sendLabel
            }}</Button>
        </div>
        <slot name="after" />
        <FormErrors :errors="errors" />
    </Stack>
</template>
