<script setup lang="ts">
import Icon from "@components/icon/Icon.vue";
import Menu from "@components/menu/Menu.vue";
import MenuItem from "@components/menu/MenuItem.vue";
import MenuSeparator from "@components/menu/MenuSeparator.vue";
import type { ChatAutomationChoicesData } from "@generated/types/automation";
import { translate } from "@shared/translate";

/**
 * The integrations an automation can use, each added or taken away with a press, and the way to connect another.
 */

// ----------[ Setup ]----------

defineProps<{
    choices: ChatAutomationChoicesData;
    used: Set<string>;
}>();

const emit = defineEmits<{
    toggle: [reference: string];
}>();

const TRIGGER =
    "h-7 gap-1.5 rounded-button px-2 text-field text-text-2 hover:bg-sel hover:text-text focus-visible:outline-2 focus-visible:outline-focus aria-expanded:bg-sel aria-expanded:text-text pointer-coarse:h-11 pointer-coarse:text-empty";
</script>

<template>
    <Menu
        :label="translate('automation.frontend.draft.add_integration')"
        :trigger-class="TRIGGER"
        sheet-on-phone
        keeps-open-without-items
    >
        <template #trigger>
            <Icon name="plus" :size="14" />
            {{ translate("automation.frontend.draft.add") }}
        </template>
        <div data-setting-line>
            <template v-for="choice in choices.integrations" :key="choice.reference">
                <MenuItem :checked="used.has(choice.reference)" @click="emit('toggle', choice.reference)">
                    <template #leading><Icon :name="choice.icon" :size="14" /></template>
                    {{ choice.name }}
                </MenuItem>
            </template>
        </div>
        <template v-if="choices.connectHref">
            <template v-if="choices.integrations.length > 0">
                <MenuSeparator />
            </template>
            <MenuItem :href="choices.connectHref">
                <template #leading><Icon name="plus" :size="14" /></template>
                {{ translate("automation.frontend.draft.connect") }}
            </MenuItem>
        </template>
    </Menu>
</template>
