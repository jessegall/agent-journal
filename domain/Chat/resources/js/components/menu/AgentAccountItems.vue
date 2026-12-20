<script setup lang="ts">
import { computed } from "vue";
import DriverMark from "@components/icon/DriverMark.vue";
import GroupLabel from "@components/list/GroupLabel.vue";
import MenuSubmenu from "@components/menu/MenuSubmenu.vue";
import { translate } from "@shared/translate";
import type { AgentAccountChoiceData } from "@generated/types/chat";
import AgentModelItems from "./AgentModelItems.vue";

/**
 * The accounts an agent can run on, each with its models behind it. With one account, or words to find, the models stand
 * in the list itself.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    accounts: AgentAccountChoiceData[];
    chosen: { account: string; model: string };
    modelLabel?: string;
    words: string;
}>();

const emit = defineEmits<{
    choose: [account: string, model: string];
}>();

// ----------[ Computed ]----------

const wanted = computed(() => props.words.trim().toLowerCase());
const isFlat = computed(() => wanted.value !== "" || props.accounts.length === 1);

const found = computed(() =>
    props.accounts
        .map((account) => ({
            account,
            models: account.models.filter((model) => model.label.toLowerCase().includes(wanted.value)),
        }))
        .filter((group) => group.models.length > 0),
);

// ----------[ Methods ]----------

function choose(account: string, model: string): void {
    emit("choose", account, model);
}
</script>

<template>
    <div class="flex max-h-60 flex-col overflow-y-auto">
        <template v-if="isFlat">
            <template v-for="group in found" :key="group.account.id">
                <template v-if="accounts.length > 1">
                    <GroupLabel place="menu">{{ group.account.label }}</GroupLabel>
                </template>
                <AgentModelItems :account="group.account" :models="group.models" :chosen="chosen" @choose="choose" />
            </template>
            <template v-if="found.length === 0">
                <p class="m-0 px-2 py-1.5 text-field text-text-3">
                    {{ translate("chat.frontend.agent_menu.none_found") }}
                </p>
            </template>
        </template>
        <template v-for="account in accounts" v-else :key="account.id">
            <MenuSubmenu :label="account.label" :note="account.id === chosen.account ? modelLabel : null">
                <template #leading><DriverMark :mark="account.mark" :size="12" /></template>
                <AgentModelItems :account="account" :models="account.models" :chosen="chosen" @choose="choose" />
            </MenuSubmenu>
        </template>
    </div>
</template>
