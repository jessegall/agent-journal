<script setup lang="ts">
import { computed, ref, watch } from "vue";
import ComposerButton from "@components/button/ComposerButton.vue";
import EffortTrack from "@components/form/EffortTrack.vue";
import DriverMark from "@components/icon/DriverMark.vue";
import MenuItem from "@components/menu/MenuItem.vue";
import MenuPanel from "@components/menu/MenuPanel.vue";
import MenuSearch from "@components/menu/MenuSearch.vue";
import MenuSeparator from "@components/menu/MenuSeparator.vue";
import Popover from "@components/menu/Popover.vue";
import { translate } from "@shared/translate";
import type { AgentAccountChoiceData, NewAgentChoiceData } from "@generated/types/chat";
import AgentAccountItems from "./AgentAccountItems.vue";
import AgentChoiceItems from "./AgentChoiceItems.vue";

/**
 * What an agent runs on: its account with a model, what other domains let you choose for a new one, and its effort, all
 * in one menu. Its button names the model, then the effort, then the account when the driver has more than one. With one
 * account its models stand in the menu itself.
 */

// ----------[ Setup ]----------

const props = withDefaults(
    defineProps<{
        accounts: AgentAccountChoiceData[];
        chosen: { account: string; model: string; effort: string };
        choices?: NewAgentChoiceData[];
        chosenOptions?: Record<string, string>;
        name?: string;
        side?: "below" | "above";
        align?: "left" | "right";
        disabled?: boolean;
    }>(),
    {
        choices: () => [],
        chosenOptions: () => ({}),
        name: "",
        side: "below",
        align: "left",
        disabled: false,
    },
);

const emit = defineEmits<{
    chooseModel: [account: string, model: string];
    chooseEffort: [effort: string];
    chooseOption: [key: string, value: string];
    addAccount: [];
}>();

const WIDTH = 280;

// ----------[ State ]----------

const isOpen = ref(false);
const words = ref("");

// ----------[ Computed ]----------

const account = computed(() => props.accounts.find((candidate) => candidate.id === props.chosen.account));
const modelLabel = computed(() => account.value?.models.find((model) => model.key === props.chosen.model)?.label);
const effortLabel = computed(() => account.value?.efforts.find((effort) => effort.key === props.chosen.effort)?.label);

const isAccountNamed = computed(
    () => props.accounts.filter((candidate) => candidate.driver === account.value?.driver).length > 1,
);

const chosenDetail = computed(() =>
    offered.value
        .flatMap((choice) => choice.options.filter((option) => option.value === props.chosenOptions[choice.key]))
        .find((option) => option.mark),
);

const buttonNote = computed(() => {
    if (props.name) return undefined;

    const beside = chosenDetail.value
        ? [modelLabel.value, effortLabel.value]
        : [effortLabel.value, isAccountNamed.value ? account.value?.label : undefined];

    return beside.filter(Boolean).join(" · ") || undefined;
});

const buttonLabel = computed(() => {
    if (props.name) return props.name;
    if (chosenDetail.value) return chosenDetail.value.label;
    if (!account.value) return translate("chat.frontend.agent_menu.no_account");

    return modelLabel.value ?? "";
});

const offered = computed(() => props.choices.filter((choice) => choice.options.length > 0));
const isSearching = computed(() => words.value.trim() !== "");

// ----------[ Watchers ]----------

watch(isOpen, () => (words.value = ""));

// ----------[ Methods ]----------

function addAccount(): void {
    isOpen.value = false;
    emit("addAccount");
}
</script>

<template>
    <Popover
        v-model:open="isOpen"
        :label="translate('chat.frontend.agent_menu.label')"
        :width="WIDTH"
        sheet-on-phone
        :side="side"
        :align="align"
    >
        <template #trigger="{ open, toggle, panelId }">
            <ComposerButton
                :label="buttonLabel"
                :note="buttonNote"
                :expanded="open"
                :panel-id="panelId"
                :disabled="disabled"
                data-agent-menu-trigger
                @click="toggle"
            >
                <template v-if="account" #leading><DriverMark :mark="account.mark" :size="12" /></template>
            </ComposerButton>
        </template>
        <slot name="head" />
        <MenuPanel :label="translate('chat.frontend.agent_menu.label')" data-agent-menu>
            <template v-if="accounts.length === 0">
                <MenuItem @click="addAccount">{{ translate("chat.frontend.agent_menu.add_account") }}</MenuItem>
            </template>
            <template v-else>
                <MenuSearch v-model="words" :label="translate('chat.frontend.agent_menu.find')" />
                <AgentAccountItems
                    :accounts="accounts"
                    :chosen="chosen"
                    :model-label="modelLabel"
                    :words="words"
                    @choose="(chosenAccount, model) => emit('chooseModel', chosenAccount, model)"
                />
                <template v-if="offered.length > 0 && !isSearching">
                    <MenuSeparator />
                    <template v-for="choice in offered" :key="choice.key">
                        <AgentChoiceItems
                            :choice="choice"
                            :chosen="chosenOptions[choice.key] ?? ''"
                            @choose="emit('chooseOption', choice.key, $event)"
                        />
                    </template>
                </template>
                <template v-if="account">
                    <MenuSeparator />
                    <EffortTrack
                        :model-value="chosen.effort"
                        :label="translate('chat.frontend.agent_menu.effort')"
                        :steps="account.efforts"
                        @update:model-value="emit('chooseEffort', $event)"
                    />
                </template>
            </template>
        </MenuPanel>
    </Popover>
</template>
