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
import type { AgentAccountChoiceData, NewChatImageData, NewChatProfileData } from "@generated/types/chat";
import AgentAccountItems from "./AgentAccountItems.vue";
import AgentImageItems from "./AgentImageItems.vue";
import AgentProfileItems from "./AgentProfileItems.vue";

/**
 * What an agent runs on: its account with a model, its profile, its image and its effort, all in one menu. With one account its
 * models stand in the menu itself.
 */

// ----------[ Setup ]----------

const props = withDefaults(
    defineProps<{
        accounts: AgentAccountChoiceData[];
        chosen: { account: string; model: string; effort: string };
        profiles?: NewChatProfileData[];
        profile?: string;
        images?: NewChatImageData[];
        image?: string;
        name?: string;
        side?: "below" | "above";
        align?: "left" | "right";
        disabled?: boolean;
    }>(),
    {
        profiles: () => [],
        profile: "",
        images: () => [],
        image: "",
        name: "",
        side: "below",
        align: "left",
        disabled: false,
    },
);

const emit = defineEmits<{
    chooseModel: [account: string, model: string];
    chooseEffort: [effort: string];
    chooseProfile: [profile: string];
    chooseImage: [image: string];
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

const buttonLabel = computed(() => {
    if (props.name) return props.name;
    if (!account.value) return translate("chat.frontend.agent_menu.no_account");

    return isAccountNamed.value ? `${account.value.label} ${modelLabel.value}` : (modelLabel.value ?? "");
});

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
                :note="name ? undefined : effortLabel"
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
                <template v-if="profiles.length > 0 && !isSearching">
                    <MenuSeparator />
                    <AgentProfileItems :profiles="profiles" :chosen="profile" @choose="emit('chooseProfile', $event)" />
                    <template v-if="images.length > 0">
                        <AgentImageItems :images="images" :chosen="image" @choose="emit('chooseImage', $event)" />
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
