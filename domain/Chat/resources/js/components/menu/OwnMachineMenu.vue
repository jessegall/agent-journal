<script setup lang="ts">
import { ref } from "vue";
import ComposerButton from "@components/button/ComposerButton.vue";
import Icon from "@components/icon/Icon.vue";
import MenuItem from "@components/menu/MenuItem.vue";
import MenuItemIcon from "@components/menu/MenuItemIcon.vue";
import MenuPanel from "@components/menu/MenuPanel.vue";
import MenuSeparator from "@components/menu/MenuSeparator.vue";
import Popover from "@components/menu/Popover.vue";
import { translate } from "@shared/translate";

/**
 * Which of your own machines a chat works on, with the folder of the chosen project on each, and the way to connect
 * another. A machine that is offline stays in the list and cannot be chosen.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    machines: readonly { key: string; name: string; path: string | null; isOnline: boolean }[];
    chosen: string;
    canConnect: boolean;
}>();

const emit = defineEmits<{
    choose: [machine: string];
    connect: [];
}>();

const WIDTH = 280;

// ----------[ State ]----------

const isOpen = ref(false);

// ----------[ Methods ]----------

function labelOfChosen(): string {
    return props.machines.find((machine) => machine.key === props.chosen)?.name ?? "";
}

function choose(machine: string): void {
    isOpen.value = false;
    emit("choose", machine);
}

function connect(): void {
    isOpen.value = false;
    emit("connect");
}
</script>

<template>
    <Popover v-model:open="isOpen" :label="translate('chat.frontend.new_chat.machine')" :width="WIDTH" sheet-on-phone>
        <template #trigger="{ open, toggle, panelId }">
            <ComposerButton
                :label="labelOfChosen()"
                :expanded="open"
                :panel-id="panelId"
                data-own-machine-trigger
                @click="toggle"
            >
                <template #leading><Icon name="laptop" :size="13" class="text-text-3" /></template>
            </ComposerButton>
        </template>
        <MenuPanel :label="translate('chat.frontend.new_chat.machine')" data-own-machine-menu>
            <template v-for="machine in machines" :key="machine.key">
                <MenuItem
                    radio
                    :checked="machine.key === chosen"
                    :disabled="!machine.isOnline && machine.key !== chosen"
                    @click="choose(machine.key)"
                >
                    <template #leading><MenuItemIcon icon="laptop" /></template>
                    <span class="flex min-w-0 flex-col">
                        <span class="truncate">{{ machine.name }}</span>
                        <span class="truncate text-small text-text-3 empty:hidden">{{ machine.path }}</span>
                    </span>
                    <template v-if="!machine.isOnline" #trailing>
                        <span class="text-small text-text-3">{{ translate("chat.frontend.new_chat.offline") }}</span>
                    </template>
                </MenuItem>
            </template>
            <template v-if="canConnect">
                <MenuSeparator />
                <MenuItem data-connect-own-machine @click="connect">
                    <template #leading><MenuItemIcon icon="plus" /></template>
                    {{ translate("chat.frontend.machine_menu.connect") }}
                </MenuItem>
            </template>
        </MenuPanel>
    </Popover>
</template>
