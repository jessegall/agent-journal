<script setup lang="ts">
import { useForm } from "@inertiajs/vue3";
import Button from "@components/button/Button.vue";
import Input from "@components/form/Input.vue";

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
        <Input v-model="form.name" name="name" autocomplete="name" />
        <Input v-model="form.email" name="email" type="email" autocomplete="email" />
        <Input v-model="form.password" name="password" type="password" autocomplete="new-password" />
        <Input v-model="form.password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" />
        <Button type="submit" variant="primary" :pending="form.processing">Create</Button>
    </form>
</template>
