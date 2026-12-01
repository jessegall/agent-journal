<script setup lang="ts">
import { router, setLayoutProps, useForm } from "@inertiajs/vue3";
import { computed } from "vue";
import Button from "@library/Button";
import EmptyState from "@library/EmptyState";
import Field from "@library/Field";
import PageHeader from "@library/PageHeader";
import Select from "@library/Select";
import { add, remove } from "@generated/routes/accounts";
import type { AccountsPage } from "@library/CoreTypes";

/**
 * The owner's accounts, each of one driver. An account is added by choosing its driver, naming it and pasting the
 * login that driver takes; its agents then run logged in as it.
 */
const props = defineProps<{
    accounts: NonNullable<AccountsPage["accounts"]>;
    drivers: NonNullable<AccountsPage["drivers"]>;
}>();

setLayoutProps({ title: "Accounts" });

const form = useForm({ driver: props.drivers[0]?.key ?? "", label: "", login: "" });

const driverOptions = computed(() => props.drivers.map((driver) => ({ value: driver.key, label: driver.label })));

const loginLabel = computed(
    () => props.drivers.find((driver) => driver.key === form.driver)?.loginLabel ?? "Login",
);

function addAccount(): void {
    form.submit(add(), { preserveScroll: true, onSuccess: () => form.reset("label", "login") });
}

function removeAccount(id: string): void {
    router.visit(remove(id), { preserveScroll: true });
}
</script>

<template>
    <PageHeader title="Accounts" :count="accounts.length" />

    <section class="flex flex-col gap-2 px-4">
        <template v-if="accounts.length === 0">
            <EmptyState title="No accounts yet" text="Add one below to run agents on it." />
        </template>
        <template v-for="account in accounts" :key="account.id">
            <div class="flex items-center gap-3 rounded border border-border px-3 py-2">
                <span class="font-medium text-text">{{ account.label }}</span>
                <span class="text-text-3">{{ account.driverLabel }}</span>
                <Button class="ml-auto" variant="danger" size="sm" @click="removeAccount(account.id)">Remove</Button>
            </div>
        </template>
    </section>

    <form class="flex max-w-xl flex-col gap-3 px-4 pt-6" @submit.prevent="addAccount">
        <h2 class="font-semibold text-text">Add an account</h2>
        <Select v-model="form.driver" :options="driverOptions" />
        <Field v-model="form.label" label="Name" :error="form.errors.label" :maxlength="80" />
        <Field v-model="form.login" :label="loginLabel" :error="form.errors.login" secret autocomplete="off" />
        <div>
            <Button type="submit" variant="primary" :pending="form.processing">Add account</Button>
        </div>
    </form>
</template>
