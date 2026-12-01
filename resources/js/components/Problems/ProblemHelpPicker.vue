<script setup lang="ts">
import { computed, ref, watch } from "vue";
import Button from "@/components/library/Button.vue";
import Dialog from "@/components/library/Dialog.vue";
import Input from "@/components/library/Input.vue";
import Select from "@/components/library/Select.vue";
import Textarea from "@/components/library/Textarea.vue";
import type { ProblemHelpData, ProblemRowData } from "@/types/generated";
import type { ProblemHelpChoice, ProblemPicker } from "./problemTypes";

/**
 * Ask for help: who helps with the problem, an agent with its state or a new one, whose driver, model and account
 * show only once it is chosen; a search and pages when there are more agents than one page; an optional plain note
 * that stays when a refused send asks for another choice. Send waits for a choice and Cancel sends nothing.
 */
const props = defineProps<{
    problem: ProblemRowData;
    page?: ProblemHelpData;
    busy: boolean;
    error: string;
}>();
const emit = defineEmits<{
    close: [];
    send: [ProblemHelpChoice, string];
    read: [ProblemPicker];
}>();

const NEW_AGENT = "new";

const picked = ref("");
const query = ref("");
const driver = ref("");
const model = ref("");
const accountId = ref("");
const note = ref("");
const driverEntry = computed(() => props.page?.startAccounts.find((entry) => entry.driver === driver.value));
const accounts = computed(() => driverEntry.value?.accounts.filter((account) => !account.unavailableReason) ?? []);
const driverOptions = computed(() =>
    (props.page?.startAccounts ?? []).map((entry) => ({ value: entry.driver, label: entry.driver })),
);
const accountOptions = computed(() => accounts.value.map((entry) => ({ value: entry.id, label: entry.label })));
const account = computed(() => accounts.value.find((candidate) => candidate.id === accountId.value));
const isNewAgent = computed(() => picked.value === NEW_AGENT);
const canSend = computed(
    () =>
        picked.value !== "" &&
        (!isNewAgent.value || (driver.value !== "" && model.value !== "" && account.value !== undefined)),
);

watch(driverEntry, (current) => {
    model.value = current?.defaultModel ?? "";
    accountId.value = accounts.value.find((item) => item.isDefault)?.id ?? "";
});

// A refusal reads the choices again; the note the owner wrote stays.
watch(
    () => props.error,
    (refusal) => refusal && emit("read", { query: query.value, chooseStart: isNewAgent.value }),
);

function chooseNewAgent(): void {
    emit("read", { query: query.value, chooseStart: true });
}

function find(): void {
    emit("read", { query: query.value, chooseStart: isNewAgent.value });
}

function send(): void {
    if (isNewAgent.value) {
        if (account.value) {
            emit(
                "send",
                {
                    driver: driver.value,
                    model: model.value,
                    accountId: account.value.id,
                    accountRevision: account.value.signInRevision,
                },
                note.value,
            );
        }

        return;
    }

    const selected = props.page?.recipients.find((recipient) => recipient.id === picked.value);

    if (selected) {
        emit("send", { actorId: selected.id, expectedSessionId: selected.expectedSessionId }, note.value);
    }
}
</script>

<template>
    <Dialog open title="Ask for help" size="sm" mobile-sheet initial-focus="[data-agent-search]" @close="emit('close')">
        <form class="space-y-3" data-problem-help @submit.prevent="send">
            <p class="m-0 font-medium text-text">{{ problem.title }}</p>
            <p class="m-0 text-small text-text-3">
                The agent gets the problem, what happened and what was tried in its chat.
            </p>
            <div class="flex gap-2">
                <Input
                    v-model="query"
                    aria-label="Find an agent"
                    data-agent-search
                    class="min-w-0 flex-1"
                    maxlength="100"
                    placeholder="Find an agent"
                    @keydown.enter.prevent="find"
                />
                <Button size="sm" @click="find">Find</Button>
            </div>
            <fieldset class="m-0 space-y-1 border-0 p-0">
                <legend class="sr-only">Who helps</legend>
                <template v-for="recipient in page?.recipients" :key="recipient.id">
                    <label class="flex items-center gap-2 text-small" data-problem-recipient>
                        <Input
                            choice="radio"
                            name="recipient"
                            :value="recipient.id"
                            :checked="picked === recipient.id"
                            @change="picked = recipient.id"
                        />
                        <span class="flex-1">{{ recipient.label }}</span>
                        <span class="text-meta text-text-3">{{ recipient.state }}</span>
                    </label>
                </template>
                <label class="flex items-center gap-2 text-small">
                    <Input
                        choice="radio"
                        name="recipient"
                        :value="NEW_AGENT"
                        :checked="picked === NEW_AGENT"
                        @change="
                            picked = NEW_AGENT;
                            chooseNewAgent();
                        "
                    />
                    A new agent for it
                </label>
            </fieldset>
            <template v-if="page?.previous || page?.next">
                <nav aria-label="Agent pages" class="flex gap-2">
                    <template v-if="page.previous">
                        <Button size="sm" @click="emit('read', { query, cursor: page.previous })">Back</Button>
                    </template>
                    <template v-if="page.next">
                        <Button size="sm" @click="emit('read', { query, cursor: page.next })">More agents</Button>
                    </template>
                </nav>
            </template>
            <template v-if="isNewAgent">
                <fieldset class="m-0 grid gap-2 rounded-field border border-border p-2" data-start-choices>
                    <legend class="px-1 text-meta text-text-3">Start choices</legend>
                    <label class="grid grid-cols-[5rem_1fr] items-center gap-2 text-small">
                        Driver
                        <Select
                            :model-value="driver"
                            :options="driverOptions"
                            aria-label="Driver"
                            data-start-driver
                            @update:model-value="(chosen: string | null) => (driver = chosen ?? '')"
                        />
                    </label>
                    <label class="grid grid-cols-[5rem_1fr] items-center gap-2 text-small">
                        Model
                        <Input v-model="model" size="sm" maxlength="100" data-start-model />
                    </label>
                    <label class="grid grid-cols-[5rem_1fr] items-center gap-2 text-small">
                        Account
                        <Select
                            :model-value="accountId"
                            :options="accountOptions"
                            :invalid="!!error"
                            aria-label="Account"
                            data-start-account
                            @update:model-value="(chosen: string | null) => (accountId = chosen ?? '')"
                        />
                    </label>
                </fieldset>
            </template>
            <label class="block text-meta text-text-3">
                A note for it (optional)
                <Textarea v-model="note" data-problem-note maxlength="4000" class="mt-1 w-full" />
            </label>
            <template v-if="error">
                <p role="alert" class="m-0 text-small text-danger">
                    {{ error }}
                </p>
            </template>
            <div class="flex justify-end gap-2">
                <Button size="sm" @click="emit('close')">Cancel</Button>
                <Button
                    type="submit"
                    size="sm"
                    variant="primary"
                    :disabled="!canSend || busy"
                    :pending="busy"
                    data-problem-send
                >
                    {{ isNewAgent ? "Start it and send" : "Send" }}
                </Button>
            </div>
        </form>
    </Dialog>
</template>
