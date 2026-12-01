<script setup lang="ts">
import { Form, Head } from "@inertiajs/vue3";
import Button from "@/components/library/Button.vue";
import Input from "@/components/library/Input.vue";
import Toggle from "@/components/library/Toggle.vue";
import { ref } from "vue";
import { store } from "@/routes/login";
import type { LoginInput } from "@/generated/types/web";
import { useDocumentTitle } from "@/framework/documentTitle";

/**
 * The sign-in page: the form, started once with the values the page gives it, blank or the local journal's own
 * account.
 */
const props = defineProps<{ title: string; form: LoginInput }>();

const email = ref(props.form.email);
const password = ref(props.form.password);
const remember = ref(props.form.shouldRemember);
const documentTitle = useDocumentTitle(() => props.title);
</script>

<template>
    <Head :title="documentTitle" />
    <main class="flex min-h-dvh items-center justify-center bg-neutral-50 p-6">
        <Form
            v-slot="{ errors, processing }"
            v-bind="store.form()"
            :reset-on-success="['password']"
            class="flex w-full max-w-sm flex-col gap-4 rounded-lg border border-neutral-200 bg-white p-6"
        >
            <h1 class="text-lg font-semibold">Sign in</h1>
            <label class="flex flex-col gap-1 text-sm">
                Email
                <Input v-model="email" name="email" type="email" autocomplete="username" required />
                <template v-if="errors.email">
                    <span class="text-red-600">{{ errors.email }}</span>
                </template>
            </label>
            <label class="flex flex-col gap-1 text-sm">
                Password
                <Input v-model="password" name="password" type="password" autocomplete="current-password" required />
                <template v-if="errors.password">
                    <span class="text-red-600">{{ errors.password }}</span>
                </template>
            </label>
            <label class="flex items-center gap-2 text-sm">
                <Toggle v-model="remember" name="remember" label="Keep me signed in" />
                Keep me signed in
            </label>
            <Button type="submit" variant="primary" :pending="processing">Sign in</Button>
        </Form>
    </main>
</template>
