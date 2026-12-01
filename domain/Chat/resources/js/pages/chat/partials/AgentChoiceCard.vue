<script setup lang="ts">
import Avatar from "@library/Avatar";
import AccountOption from "./AccountOption.vue";
import MachineDriverOption from "./MachineDriverOption.vue";
import Button from "@library/Button";
import Icon from "@library/Icon";
import ListBox from "@library/ListBox";
import MenuItem from "@library/MenuItem";
import Popover from "@library/Popover";
import SegmentedControl from "@library/SegmentedControl";
import { useAppContext } from "@library/appContext";
import { accountsPage } from "@library/sessionStarts";
import { computed, nextTick, ref, useTemplateRef } from "vue";
import type { StartAccount, StartDriverChoice } from "../../../composables/useStartDriverChoice";

/**
 * New chat's Agent: one card naming the account, its model and effort, and Default while they are the defaults. Its
 * list opens on a layer above the dialog: the signed-in accounts, then Model and Effort, then the defaults' actions.
 */
const props = defineProps<{ choice: StartDriverChoice; disabled: boolean; isOnMachine?: boolean }>();
const emit = defineEmits<{ changeDefaults: [] }>();

const LIST_ID = "agent-choice-accounts";
const ADD_ACCOUNT_ID = "agent-choice-add-account";

const isOpen = ref(false);
const activeId = ref<string | null>(null);
const choices = useTemplateRef<HTMLElement>("choices");
const trigger = useTemplateRef<InstanceType<typeof Button>>("trigger");
const anchor = computed<HTMLElement | null>(() => trigger.value?.$el ?? null);
const list = useTemplateRef<InstanceType<typeof ListBox>>("list");

const { driverLabel } = useAppContext();
const entry = computed(() => props.choice.chosenAccount.value);
// The driver shown: the chosen account's, or on the machine the chosen driver itself, which needs no account.
const driver = computed(() => (props.isOnMachine ? props.choice.chosenDriver.value : entry.value?.driver));
const settings = computed(() => `${props.choice.model.value ?? ""} · ${props.choice.effort.value ?? ""}`);
const models = computed(() => (driver.value?.models ?? []).map((model) => ({ value: model, label: model })));
const efforts = computed(() => (driver.value?.efforts ?? []).map((effort) => ({ value: effort, label: effort })));
const model = computed({
    get: () => props.choice.model.value ?? "",
    set: (value: string) => (props.choice.model.value = value),
});
const effort = computed({
    get: () => props.choice.effort.value ?? "",
    set: (value: string) => (props.choice.effort.value = value),
});

function optionId(account: StartAccount): string {
    return `${LIST_ID}-${account.account.id}`;
}

function driverOptionId(family: string): string {
    return `${LIST_ID}-driver-${family}`;
}

// The list's option of what is chosen now: the driver on the machine, else the account; none before a choice.
const chosenOptionId = computed<string | null>(() => {
    if (props.isOnMachine) {
        return driver.value === undefined ? null : driverOptionId(driver.value.family);
    }

    return entry.value === undefined ? null : optionId(entry.value);
});

async function open(): Promise<void> {
    if (props.disabled) {
        return;
    }

    activeId.value = chosenOptionId.value;
    isOpen.value = true;
    await nextTick();
    choices.value?.focus();
}

function toggle(): void {
    if (isOpen.value) {
        isOpen.value = false;

        return;
    }

    void open();
}

/** Closes the list and gives the focus back to the card. */
async function close(): Promise<void> {
    isOpen.value = false;
    await nextTick();
    anchor.value?.focus();
}

// Up, Down and Enter drive the accounts, except inside Model and Effort, whose arrows are their own; Enter closes the
// list on a choice and Tab leaves it for the card.
function press(event: KeyboardEvent): void {
    if (event.key === "Tab") {
        event.preventDefault();
        void close();

        return;
    }

    const target = event.target as HTMLElement;

    if (target.closest("a") !== null) {
        return;
    }

    if (target.closest('[role="radiogroup"]') !== null && event.key !== "Enter") {
        return;
    }

    list.value?.controlKeys(event);

    if (event.key === "Enter") {
        event.preventDefault();
        void close();
    }
}

function changeDefaults(): void {
    isOpen.value = false;
    emit("changeDefaults");
}
</script>

<template>
    <div class="space-y-1.5" data-agent-choice>
        <Button
            ref="trigger"
            variant="bare"
            type="button"
            aria-haspopup="dialog"
            :aria-expanded="isOpen"
            :disabled="disabled"
            class="flex w-full items-center gap-2.5 rounded-field border border-border-2 px-2.5 py-1.5 text-left hover:border-border-3 hover:bg-hover"
            data-agent-card
            @click="toggle"
            @keydown.down.prevent="open"
        >
            <template v-if="driver !== undefined">
                <Avatar :participant="{ kind: 'agent', driver: driver.family }" />
                <span class="min-w-0 flex-1 truncate">
                    <span class="text-small text-text" data-agent-runs-as>{{
                        isOnMachine ? `${driverLabel(driver.family)} · this machine's own login` : entry?.account.label
                    }}</span>
                    <span class="ml-1.5 text-meta text-text-3" data-agent-settings>{{ settings }}</span>
                </span>
                <template v-if="!isOnMachine && choice.isDefault.value">
                    <span class="text-meta text-text-3" data-agent-default>Default</span>
                </template>
            </template>
            <Icon name="caret" :size="13" class="flex-none text-text-3" />
        </Button>
        <Popover v-model:open="isOpen" label="Agent" :anchor="anchor" :width="360">
            <div ref="choices" tabindex="-1" class="outline-none" @keydown="press">
                <ListBox
                    :id="LIST_ID"
                    ref="list"
                    v-model:active-id="activeId"
                    size="bare"
                    label="Accounts"
                    class="py-1"
                >
                    <template v-if="isOnMachine">
                        <template v-for="each in choice.allDrivers.value" :key="each.family">
                            <MachineDriverOption
                                :id="driverOptionId(each.family)"
                                :driver="each"
                                :checked="each.family === driver?.family"
                                @choose="choice.chooseDriver(each)"
                            />
                        </template>
                    </template>
                    <template v-for="account in isOnMachine ? [] : choice.accounts.value" :key="account.account.id">
                        <AccountOption
                            :id="optionId(account)"
                            :entry="account"
                            :checked="account.account.id === choice.accountId.value"
                            @choose="choice.chooseAccount(account)"
                        />
                    </template>
                    <MenuItem
                        v-if="!isOnMachine && choice.notSignedIn.value.length > 0"
                        :id="ADD_ACCOUNT_ID"
                        :href="accountsPage.url()"
                        option
                        data-add-account
                    >
                        Add an account
                    </MenuItem>
                </ListBox>
                <template v-if="driver !== undefined">
                    <div class="space-y-2 border-t border-line px-3 py-2.5">
                        <div class="flex items-start gap-2">
                            <span class="w-12 flex-none pt-1.5 text-meta text-text-3">Model</span>
                            <SegmentedControl
                                v-model="model"
                                label="Model"
                                :items="models"
                                class="min-w-0 flex-wrap"
                                data-agent-model
                            />
                        </div>
                        <div class="flex items-center gap-2">
                            <span class="w-12 text-meta text-text-3">Effort</span>
                            <SegmentedControl v-model="effort" label="Effort" :items="efforts" data-agent-effort />
                        </div>
                    </div>
                </template>
                <template v-if="!isOnMachine">
                    <div class="border-t border-line py-1">
                        <template v-if="!choice.isDefault.value">
                            <MenuItem data-use-defaults @click="choice.useDefaults()">Use the defaults</MenuItem>
                        </template>
                        <MenuItem data-change-defaults @click="changeDefaults">Change the defaults</MenuItem>
                    </div>
                </template>
            </div>
        </Popover>
    </div>
</template>
