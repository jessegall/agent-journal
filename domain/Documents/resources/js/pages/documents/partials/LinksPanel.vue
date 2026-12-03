<script setup lang="ts">
import Input from "@components/form/Input.vue";
import { sendPageAction } from "@shared/pageActions";
import { Link, useForm } from "@inertiajs/vue3";
import type { RecordCard } from "@shared/CoreTypes";
import Button from "@components/button/Button.vue";
import { addLink, removeLink } from "@shared/linkRoutes";
import FormErrors from "@components/form/FormErrors.vue";
import { formSendingHooks } from "@shared/usePageChanges";

/**
 * The records this one is linked to that you may see, each opening its own page, and the picker that links another
 * record by its reference, such as task 7 or plan 3.
 */
const props = defineProps<{ source: string; links: RecordCard[] }>();

const form = useForm({ source: props.source, target: "" });

function add(): void {
    form.post(addLink.url(), {
        preserveScroll: true,
        onSuccess: () => form.reset("target"),
        ...formSendingHooks(),
    });
}

function remove(link: RecordCard): void {
    sendPageAction(removeLink(), { source: props.source, target: link.label }, { only: [] });
}
</script>

<template>
    <section class="flex flex-col gap-2">
        <h2 class="text-heading">Links</h2>
        <template v-for="link in links" :key="link.id">
            <div class="flex items-center gap-2">
                <component :is="link.route ? Link : 'span'" :href="link.route ?? undefined" class="flex gap-2">
                    <span class="font-mono tabular-nums">{{ link.label }}</span>
                    <span>{{ link.title }}</span>
                </component>
                <Button @click="remove(link)">Remove</Button>
            </div>
        </template>
        <form class="flex gap-2" @submit.prevent="add">
            <Input
                v-model="form.target"
                class="flex-1"
                maxlength="64"
                placeholder="Link to, such as task 7 or plan 3"
            />
            <Button type="submit" :pending="form.processing" :disabled="form.processing || form.target.trim() === ''"
                >Add link</Button
            >
            <FormErrors :errors="form.errors" />
        </form>
    </section>
</template>
