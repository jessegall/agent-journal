<script setup lang="ts">
import { useForm } from "@inertiajs/vue3";
import Button from "@library/Button";
import Icon from "@library/Icon";
import Input from "@library/Input";
import Select from "@library/Select";
import { useAppContext } from "@library/appContext";
import { accountsPage, startAgent } from "@library/sessionStarts";
import { computed, watch } from "vue";

/**
 * New chat, centered on its page: it starts an agent on a driver and one of its accounts, with the model and effort
 * chosen, and opens the chat with it; the first message sent there is what the agent's first run answers.
 */
const props = defineProps<{ agentName: string }>();

const NAME_MAXIMUM = 80;

const EFFORTS = [
    { value: "low", label: "Low" },
    { value: "medium", label: "Medium" },
    { value: "high", label: "High" },
];

const { drivers, startAccounts } = useAppContext();

const form = useForm({
    name: "",
    driver: drivers.value[0]?.key ?? "",
    accountId: "",
    model: "",
    effort: "medium",
});

const driverOptions = computed(() => drivers.value.map((driver) => ({ value: driver.key, label: driver.label })));

const accountOptions = computed(() =>
    startAccounts.value
        .filter((account) => account.driver === form.driver)
        .map((account) => ({ value: account.id, label: account.label })),
);

// A driver's own accounts only: changing the driver picks its first account.
watch(
    accountOptions,
    (options) => {
        if (!options.some((option) => option.value === form.accountId)) {
            form.accountId = options[0]?.value ?? "";
        }
    },
    { immediate: true },
);

const notReady = computed<string | null>(() => {
    if (accountOptions.value.length === 0) return "Add an account of this driver first.";
    if (form.model.trim() === "") return "Name the model the agent runs on.";

    return null;
});

function start(): void {
    if (notReady.value !== null || form.processing) {
        return;
    }

    form.transform((data) => ({ ...data, name: data.name.trim() || props.agentName })).submit(startAgent());
}
</script>

<template>
    <section class="m-auto flex w-full max-w-125 flex-col gap-3" aria-labelledby="new-chat-title" data-new-chat-form>
        <h1 id="new-chat-title" class="m-0 text-title font-medium text-text">New chat</h1>
        <div class="flex flex-col divide-y divide-border">
            <div class="flex items-center gap-3 py-2.5" data-new-chat-row="name">
                <label for="new-chat-name" class="w-16 flex-none text-small text-text-3">Name</label>
                <Input
                    id="new-chat-name"
                    v-model="form.name"
                    class="flex-1 border-transparent hover:border-border"
                    :maxlength="NAME_MAXIMUM"
                    :placeholder="agentName"
                    aria-label="Name"
                    autofocus
                />
            </div>
            <div class="flex items-center gap-3 py-2.5" data-new-chat-row="driver">
                <span class="w-16 flex-none text-small text-text-3">Driver</span>
                <Select v-model="form.driver" class="flex-1" :options="driverOptions" />
            </div>
            <div class="flex items-center gap-3 py-2.5" data-new-chat-row="account">
                <span class="w-16 flex-none text-small text-text-3">Account</span>
                <template v-if="accountOptions.length === 0">
                    <span class="flex-1 text-small text-text-3">No account of this driver yet.</span>
                    <Button variant="primary" :href="accountsPage.url()" data-add-account>Add an account</Button>
                </template>
                <template v-else>
                    <Select v-model="form.accountId" class="flex-1" :options="accountOptions" />
                </template>
            </div>
            <div class="flex items-center gap-3 py-2.5" data-new-chat-row="model">
                <label for="new-chat-model" class="w-16 flex-none text-small text-text-3">Model</label>
                <Input id="new-chat-model" v-model="form.model" class="flex-1" placeholder="such as haiku" />
            </div>
            <div class="flex items-center gap-3 py-2.5" data-new-chat-row="effort">
                <span class="w-16 flex-none text-small text-text-3">Effort</span>
                <Select v-model="form.effort" class="flex-1" :options="EFFORTS" />
            </div>
        </div>
        <template v-if="Object.keys(form.errors).length > 0">
            <p class="m-0 flex items-center gap-1.5 text-small text-danger" role="alert" data-new-chat-refusal>
                <Icon name="alert" :size="14" />{{ Object.values(form.errors)[0] }}
            </p>
        </template>
        <div class="flex justify-end">
            <Button
                variant="primary"
                :pending="form.processing"
                :disabled="notReady !== null"
                :title="notReady ?? undefined"
                data-new-chat-start
                @click="start"
                >Start</Button
            >
        </div>
    </section>
</template>
