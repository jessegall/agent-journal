<script setup lang="ts">
import { computed, ref } from "vue";
import SelectSetting from "@components/form/SelectSetting.vue";
import Popover from "@components/menu/Popover.vue";
import AgentChoiceSummary from "./AgentChoiceSummary.vue";
import AgentAccountList from "./AgentAccountList.vue";
import CardButton from "@components/button/CardButton.vue";
import type { NewChatAccountData, NewChatFormData } from "@generated/types/chat";

/**
 * The agent of a new chat as the design draws it: a card naming the account it runs on with its model and effort,
 * opening a popover that chooses the account and sets the model and effort.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    form: NewChatFormData;
    disabled: boolean;
}>();

const accountId = defineModel<string>("account", { required: true });
const model = defineModel<string>("model", { required: true });
const effort = defineModel<string>("effort", { required: true });

// ----------[ State ]----------

const isOpen = ref(false);

// ----------[ Computed ]----------

const account = computed(() => props.form.accounts.find((choice) => choice.id === accountId.value));
const models = computed(() => (account.value?.models ?? []).map((value) => ({ value, label: value })));
const efforts = computed(() => (account.value?.efforts ?? []).map((value) => ({ value, label: value })));

// ----------[ Methods ]----------

function chooseAccount(choice: NewChatAccountData): void {
    accountId.value = choice.id;
    model.value = choice.models[0] ?? "";
    effort.value = choice.efforts[0] ?? "";
}
</script>

<template>
    <div data-agent-choice>
        <Popover v-model:open="isOpen" :label="form.agentLabel" :width="360">
            <template #trigger="{ open, toggle }">
                <CardButton
                    aria-haspopup="dialog"
                    :aria-expanded="open"
                    :disabled="disabled"
                    data-agent-card
                    @click="toggle"
                >
                    <AgentChoiceSummary :account="account" :model="model" :effort="effort" />
                </CardButton>
            </template>
            <AgentAccountList :form="form" :account-id="accountId" @choose-account="chooseAccount" />
            <template v-if="account">
                <div class="space-y-2 border-t border-line px-3 py-2.5">
                    <SelectSetting v-model="model" :title="form.modelLabel" :options="models" data-agent-model />
                    <SelectSetting v-model="effort" :title="form.effortLabel" :options="efforts" data-agent-effort />
                </div>
            </template>
        </Popover>
    </div>
</template>
