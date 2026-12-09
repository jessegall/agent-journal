<script setup lang="ts">
import ItemAction from "@domain/chat/components/button/ItemAction.vue";
import SettingItem from "@components/display/SettingItem.vue";
import Avatar from "./Avatar.vue";
import AccountOption from "./AccountOption.vue";
import Icon from "@components/icon/Icon.vue";
import ListBox from "@components/list/ListBox.vue";
import MenuItem from "@components/menu/MenuItem.vue";
import Popover from "@components/menu/Popover.vue";
import SegmentedControl from "@components/tabs/SegmentedControl.vue";
import { useAppContext } from "@shared/appContext";
import { accountsPage } from "@shared/sessionStarts";
import { computed, nextTick, ref, useTemplateRef } from "vue";
import type { StartAccount, StartDriverChoice } from "../../../composables/useStartDriverChoice";

/**
 * New chat's Agent: one card naming the account, its model and effort, and Default while they are the defaults. Its
 * list opens on a layer above the dialog: the signed-in accounts, then Model and Effort, then the defaults' actions.
 */
const props = defineProps<{ choice: StartDriverChoice; disabled: boolean }>();
const emit = defineEmits<{ changeDefaults: [] }>();

const LIST_ID = "agent-choice-accounts";
const ADD_ACCOUNT_ID = "agent-choice-add-account";

const isOpen = ref(false);
const activeId = ref<string | null>(null);
const choices = useTemplateRef<HTMLElement>("choices");
const trigger = useTemplateRef<InstanceType<typeof ItemAction>>("trigger");
const anchor = computed<HTMLElement | null>(() => trigger.value?.$el ?? null);
const list = useTemplateRef<InstanceType<typeof ListBox>>("list");

const { driverLabel } = useAppContext();
const entry = computed(() => props.choice.selectedAccount.value);
// The driver shown: the chosen account's.
const driver = computed(() => entry.value?.driver);
// The model and effort, after the driver's name when the account runs on another driver than its own.
const settings = computed(() => {
    const runs = `${props.choice.model.value ?? ""} · ${props.choice.effort.value ?? ""}`;
    const other = props.choice.driverOptions.value.find(
        (option) => option.value === props.choice.family.value && option.value !== driver.value?.family,
    );

    return other === undefined ? runs : `${other.label} · ${runs}`;
});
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
const runsOn = computed({
    get: () => props.choice.family.value ?? "",
    set: (key: string) => props.choice.chooseDriver(key),
});

function optionId(account: StartAccount): string {
    return `${LIST_ID}-${account.account.id}`;
}


// The list's option of what is chosen now: the account; none before a choice.
const selectedOptionId = computed<string | null>(() => {
    return entry.value === undefined ? null : optionId(entry.value);
});

async function open(): Promise<void> {
    if (props.disabled) {
        return;
    }

    activeId.value = selectedOptionId.value;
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
    <div data-agent-choice>
        <ItemAction
            ref="trigger"
            appearance="card"
            marked
            aria-haspopup="dialog"
            :expanded="isOpen"
            :disabled="disabled"
            class="gap-2.5 hover:border-border-3"
            data-agent-card
            @click="toggle"
            @keydown.down.prevent="open"
        >
            <template v-if="driver !== undefined">
                <Avatar :participant="{ kind: 'agent', driver: driver.family }" />
                <span class="min-w-0 flex-1 truncate">
                    <span class="text-small text-text" data-agent-runs-as>{{
                        entry?.account.label
                    }}</span>
                    <span class="ml-1.5 text-meta text-text-3" data-agent-settings>{{ settings }}</span>
                </span>
                <template v-if="choice.isDefault.value">
                    <span class="text-meta text-text-3" data-agent-default>Default</span>
                </template>
            </template>
            <Icon name="caret" :size="13" class="flex-none text-text-3" />
        </ItemAction>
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
                    <template v-for="account in choice.accounts.value" :key="account.account.id">
                        <AccountOption
                            :id="optionId(account)"
                            :entry="account"
                            :checked="account.account.id === choice.accountId.value"
                            @choose="choice.chooseAccount(account)"
                        />
                    </template>
                    <template v-if="choice.notSignedIn.value.length > 0">
                        <MenuItem
                            :id="ADD_ACCOUNT_ID"
                            :href="accountsPage.url()"
                            option
                            data-add-account
                        >
                            Add an account
                        </MenuItem>
                    </template>
                </ListBox>
                <template v-if="driver !== undefined">
                    <div class="space-y-2 border-t border-line px-3 py-2.5">
                        <template v-if="choice.driverOptions.value.length > 1">
                            <SettingItem compact width="short" title="Driver">
                                <SegmentedControl
                                    v-model="runsOn"
                                    label="Driver"
                                    :items="choice.driverOptions.value"
                                    data-agent-driver
                                />
                            </SettingItem>
                        </template>
                        <SettingItem compact width="short" title="Model" start>
                            <SegmentedControl
                                v-model="model"
                                label="Model"
                                :items="models"
                                class="min-w-0 flex-wrap"
                                data-agent-model
                            />
                        </SettingItem>
                        <SettingItem compact width="short" title="Effort">
                            <SegmentedControl v-model="effort" label="Effort" :items="efforts" data-agent-effort />
                        </SettingItem>
                    </div>
                </template>
                <div class="border-t border-line py-1">
                    <template v-if="!choice.isDefault.value">
                        <MenuItem data-use-defaults @click="choice.useDefaults()">Use the defaults</MenuItem>
                    </template>
                    <MenuItem data-change-defaults @click="changeDefaults">Change the defaults</MenuItem>
                </div>
            </div>
        </Popover>
    </div>
</template>
