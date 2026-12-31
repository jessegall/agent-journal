<script setup lang="ts">
import DriverMark from "@components/icon/DriverMark.vue";
import MenuSubmenu from "@components/menu/MenuSubmenu.vue";
import type { AgentAccountChoiceData } from "@generated/types/chat";
import AgentModelItems from "./AgentModelItems.vue";

/**
 * The accounts an agent can run on, each with its models behind it. With one account the models stand in the list itself.
 */

// ----------[ Setup ]----------

defineProps<{
    accounts: AgentAccountChoiceData[];
    chosen: { account: string; model: string };
    modelLabel?: string;
}>();

const emit = defineEmits<{
    choose: [account: string, model: string];
}>();

// ----------[ Methods ]----------

function choose(account: string, model: string): void {
    emit("choose", account, model);
}
</script>

<template>
    <div class="flex max-h-60 flex-col overflow-y-auto">
        <template v-for="account in accounts" :key="account.id">
            <template v-if="accounts.length === 1">
                <AgentModelItems :account="account" :models="account.models" :chosen="chosen" @choose="choose" />
            </template>
            <template v-else>
                <MenuSubmenu :label="account.label" :note="account.id === chosen.account ? modelLabel : null">
                    <template #leading><DriverMark :mark="account.mark" :size="12" /></template>
                    <AgentModelItems :account="account" :models="account.models" :chosen="chosen" @choose="choose" />
                </MenuSubmenu>
            </template>
        </template>
    </div>
</template>
