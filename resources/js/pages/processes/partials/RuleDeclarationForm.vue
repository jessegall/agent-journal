<script setup lang="ts">
import type { UrlMethodPair } from "@inertiajs/core";
import { Form } from "@inertiajs/vue3";
import Button from "@components/button/Button.vue";
import FormErrors from "@components/form/FormErrors.vue";
import Input from "@components/form/Input.vue";
import Textarea from "@components/form/Textarea.vue";

defineProps<{ action: UrlMethodPair; revision: number; label: string; needsReason?: boolean }>();
</script>

<template>
    <details>
        <summary>{{ label }}</summary>
        <Form :action="action" v-slot="{ processing, errors }" class="flex flex-col gap-2">
            <label class="flex flex-col gap-1">
                Rule declaration JSON
                <Textarea name="declaration" required />
            </label>
            <Input type="hidden" name="expected_revision" :model-value="String(revision)" />
            <label v-if="needsReason" class="flex flex-col gap-1">
                Reason
                <Input name="reason" />
            </label>
            <Button type="submit" variant="bordered" :pending="processing">{{ label }}</Button>
            <FormErrors :errors="errors" />
        </Form>
    </details>
</template>
