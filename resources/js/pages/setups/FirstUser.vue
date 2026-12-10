<script setup lang="ts">
import { useForm } from "@inertiajs/vue3";

/**
 * The journal's first user: a name, an email and a password, which signs them in.
 */
const props = defineProps<{ form: { name: string; email: string } }>();
const form = useForm({ name: props.form.name, email: props.form.email, password: "", password_confirmation: "" });

function createFirstUser(): void {
    form.post("/setup");
}
</script>

<template>
    <form @submit.prevent="createFirstUser">
        <input v-model="form.name" name="name" autocomplete="name" />
        <input v-model="form.email" name="email" type="email" autocomplete="email" />
        <input v-model="form.password" name="password" type="password" autocomplete="new-password" />
        <input v-model="form.password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" />
        <button type="submit" :disabled="form.processing">Create</button>
    </form>
</template>
