<script setup lang="ts">
import { computed, ref } from "vue";
import ComposerButton from "@components/button/ComposerButton.vue";
import Icon from "@components/icon/Icon.vue";
import MenuItem from "@components/menu/MenuItem.vue";
import MenuItemIcon from "@components/menu/MenuItemIcon.vue";
import MenuPanel from "@components/menu/MenuPanel.vue";
import Popover from "@components/menu/Popover.vue";
import { translate } from "@shared/translate";
import type { AgentAccountChoiceData, ChatMachineData } from "@generated/types/chat";

/**
 * On which machine an agent works: the server, or one of the user's machines. A machine that takes no chat now stays in
 * the list, with why.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    machines: ChatMachineData[];
    chosen: string;
    account?: AgentAccountChoiceData;
    hasProject: boolean;
    disabled?: boolean;
}>();

const emit = defineEmits<{
    choose: [machine: string];
}>();

const WIDTH = 280;

// ----------[ State ]----------

const isOpen = ref(false);

// ----------[ Computed ]----------

const options = computed(() =>
    props.machines.map((machine) => ({ name: machine.name, reason: reasonOf(machine), note: noteOf(machine) })),
);

// ----------[ Methods ]----------

/** An agent on another machine works in a copy of a project. */
function reasonOf(machine: ChatMachineData): string | null {
    if (machine.reason) return machine.reason;

    return props.hasProject ? null : translate("chat.frontend.machine_menu.needs_project");
}

/** A machine gets the program of the account by itself when it has none. */
function noteOf({ drivers }: ChatMachineData): string | null {
    if (!props.account || drivers.includes(props.account.driver)) return null;

    return translate("chat.frontend.machine_menu.installs", { program: props.account.mark.label });
}

function choose(machine: string): void {
    isOpen.value = false;
    emit("choose", machine);
}
</script>

<template>
    <Popover v-model:open="isOpen" :label="translate('chat.frontend.machine_menu.label')" :width="WIDTH" sheet-on-phone>
        <template #trigger="{ open, toggle, panelId }">
            <ComposerButton
                :label="chosen || translate('chat.frontend.machine_menu.server')"
                :expanded="open"
                :panel-id="panelId"
                :disabled="disabled"
                data-machine-menu-trigger
                @click="toggle"
            >
                <template #leading>
                    <Icon :name="chosen ? 'laptop' : 'journal'" :size="13" class="text-text-3" />
                </template>
            </ComposerButton>
        </template>
        <MenuPanel :label="translate('chat.frontend.machine_menu.label')" data-machine-menu>
            <MenuItem radio :checked="chosen === ''" @click="choose('')">
                <template #leading><MenuItemIcon icon="journal" /></template>
                {{ translate("chat.frontend.machine_menu.server") }}
            </MenuItem>
            <template v-for="{ name, reason, note } in options" :key="name">
                <MenuItem radio :checked="chosen === name" :disabled="reason !== null" @click="choose(name)">
                    <template #leading><MenuItemIcon icon="laptop" /></template>
                    {{ name }}
                    <template v-if="reason ?? note" #trailing>
                        <span class="text-small text-text-3" v-text="reason ?? note" />
                    </template>
                </MenuItem>
            </template>
        </MenuPanel>
    </Popover>
</template>
