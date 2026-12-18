<script setup lang="ts">
import SettingItem from "@components/display/SettingItem.vue";
import TextLink from "@components/text/TextLink.vue";
import AgentChoiceCard from "../../../components/form/AgentChoiceCard.vue";
import type { ChatNewPage } from "@generated/types/chat";

/**
 * What the agent of a new chat runs on, or the way to add an account when there is none.
 */

// ----------[ Setup ]----------

defineProps<{
    form: Required<ChatNewPage>["form"];
    disabled: boolean;
}>();

const account = defineModel<string>("account", { required: true });
const model = defineModel<string>("model", { required: true });
const effort = defineModel<string>("effort", { required: true });
</script>

<template>
    <SettingItem compact :title="form.agentLabel" class="border-t border-line px-3 py-2.5" data-new-chat-item="agent">
        <template v-if="form.accounts.length > 0">
            <AgentChoiceCard
                v-model:account="account"
                v-model:model="model"
                v-model:effort="effort"
                :form="form"
                :disabled="disabled"
            />
        </template>
        <template v-else>
            <p class="text-small text-text-3">
                {{ form.noAccountText }}
                <TextLink :href="form.addAccountHref">{{ form.addAccountLabel }}</TextLink>
            </p>
        </template>
    </SettingItem>
</template>
