<script setup lang="ts">
import { useForm } from "@inertiajs/vue3";
import Button from "@components/button/Button.vue";
import Field from "@components/form/Field.vue";

/**
 * A field for a pasted token and the button that sends it to the address the server names, keeping the page's state.
 * The field is emptied whatever the answer, so the token stays nowhere in the page; a refusal shows under the field.
 */
const props = defineProps<{ address: string; label: string; sendLabel: string }>();

const form = useForm({ token: "" });

function send(): void {
    form.post(props.address, { preserveScroll: true, preserveState: true, onFinish: () => form.reset("token") });
}
</script>

<template>
    <form class="w-full space-y-3 text-left" data-secret-token-form @submit.prevent="send">
        <Field v-model="form.token" :label="label" secret autocomplete="off" :error="form.errors.token" />
        <slot name="hint" />
        <div class="flex items-center gap-3">
            <Button type="submit" variant="primary" size="small" :pending="form.processing" data-secret-token-send>
                {{ sendLabel }}
            </Button>
            <slot />
        </div>
    </form>
</template>
