<script setup lang="ts">
import { computed } from "vue";
import LevelMark from "@components/display/LevelMark.vue";
import Icon from "@components/icon/Icon.vue";
import Menu from "@components/menu/Menu.vue";
import { READER_BUTTON } from "@components/reader/readerFacts";
import SettingChoices from "@components/reader/SettingChoices.vue";
import { chosenAmong } from "@shared/askedActions";
import { translate } from "@shared/translate";
import type { ReaderSettingData } from "@/generated/types/core";

/**
 * One setting of a record as a button with its name and value on it, and a menu of its values.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    setting: ReaderSettingData;
}>();

// ----------[ Computed ]----------

const current = computed(() => chosenAmong(props.setting.choices));
const value = computed(() => current.value?.label ?? translate("core.frontend.reader.setting_menu.not_set"));
</script>

<template>
    <Menu
        :label="`${setting.title}: ${value}`"
        align="left"
        :keeps-mounted="false"
        :trigger-class="READER_BUTTON"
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
