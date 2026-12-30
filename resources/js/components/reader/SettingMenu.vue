<script setup lang="ts">
import { computed } from "vue";
import BaseButton from "@components/button/BaseButton.vue";
import LevelMark from "@components/display/LevelMark.vue";
import SwitchMark from "@components/form/SwitchMark.vue";
import Icon from "@components/icon/Icon.vue";
import Menu from "@components/menu/Menu.vue";
import SettingChoices from "@components/reader/SettingChoices.vue";
import { READER_BUTTON } from "@components/reader/readerFacts";
import { useSettingSwitch } from "@/composables/useSettingSwitch";
import { chosenAmong } from "@shared/askedActions";
import { translate } from "@shared/translate";
import type { ReaderSettingData } from "@/generated/types/core";

/**
 * One setting of a record as a button with its name and value on it and a menu of its values, or as a button that
 * turns it on or off.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    setting: ReaderSettingData;
}>();

// ----------[ Composables ]----------

const { isOn, turn } = useSettingSwitch(() => props.setting);

// ----------[ Computed ]----------

const current = computed(() => chosenAmong(props.setting.choices));
const value = computed(() => current.value?.label ?? translate("core.frontend.reader.setting_menu.not_set"));
</script>

<template>
    <template v-if="setting.isSwitch">
        <BaseButton
            role="switch"
            :aria-checked="isOn"
            :class="READER_BUTTON"
            :data-setting-switch="setting.title.toLowerCase()"
            @click="turn"
        >
            {{ setting.title }}
            <SwitchMark :checked="isOn" />
        </BaseButton>
    </template>
    <template v-else>
        <Menu
            :label="`${setting.title}: ${value}`"
            align="left"
            :keeps-mounted="false"
            look="bordered"
            sheet-on-phone
            :data-setting-menu="setting.title.toLowerCase()"
        >
            <template #trigger>
                <span class="text-text-3">{{ setting.title }}</span>
                <template v-if="setting.mark">
                    <LevelMark :mark="setting.mark" :level="current?.level ?? null" />
                </template>
                {{ value }}
                <Icon name="caret" :size="12" class="text-text-3" />
            </template>
            <template #header>
                <p class="m-0 px-3.5 pt-2 text-small text-text-3">{{ setting.title }}</p>
            </template>
            <SettingChoices :setting="setting" :current="current?.label" />
        </Menu>
    </template>
</template>
