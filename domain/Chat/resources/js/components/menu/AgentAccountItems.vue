<script setup lang="ts">
import DriverMark from "@components/icon/DriverMark.vue";
import MenuItem from "@components/menu/MenuItem.vue";
import MenuSubmenu from "@components/menu/MenuSubmenu.vue";
import type { AgentAccountChoiceData } from "@generated/types/chat";
import AgentModelItems from "./AgentModelItems.vue";

/**
 * The accounts an agent can run on, each with how much of it is used and its models behind it. One it cannot go on with
 * says why. With one account the models stand in the list itself.
 */

// ----------[ Setup ]----------

const props = defineProps<{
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

function noteOf(account: AgentAccountChoiceData): string | undefined {
    const model = account.id === props.chosen.account ? props.modelLabel : undefined;

    return [model, account.usage].filter(Boolean).join(" · ") || undefined;
}
</script>

<template>
    <div class="flex max-h-60 flex-col overflow-y-auto">
        <template v-for="account in accounts" :key="account.id">
            <template v-if="accounts.length === 1">
                <AgentModelItems :account="account" :models="account.models" :chosen="chosen" @choose="choose" />
            </template>
            <template v-else-if="account.lockedBy">
                <MenuItem disabled data-locked-account>
                    <template #leading><DriverMark :mark="account.mark" :size="12" /></template>
                    {{ account.label }}
                    <template #trailing>
                        <span class="text-small text-text-3">{{ account.lockedBy }}</span>
                    </template>
                </MenuItem>
            </template>
            <template v-else>
                <MenuSubmenu :label="account.label" :note="noteOf(account)">
                    <template #leading><DriverMark :mark="account.mark" :size="12" /></template>
                    <template v-if="account.note">
                        <p class="m-0 px-2 py-1.5 text-small text-text-3" data-account-note>{{ account.note }}</p>
                    </template>
                    <AgentModelItems :account="account" :models="account.models" :chosen="chosen" @choose="choose" />
                </MenuSubmenu>
            </template>
        </template>
    </div>
</template>
