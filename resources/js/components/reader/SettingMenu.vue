<script setup lang="ts">
import { computed } from "vue";
import LevelMark from "@components/display/LevelMark.vue";
import Icon from "@components/icon/Icon.vue";
import Menu from "@components/menu/Menu.vue";
import MenuItem from "@components/menu/MenuItem.vue";
import { chosenAmong } from "@shared/askedActions";
import { translate } from "@shared/translate";
import { useHostedActions } from "@shared/usePageActions";
import type { PanelListSize } from "@shared/usePanelListView";
import type { ReaderSettingData } from "@/generated/types/core";

/**
 * One setting of a record as a button with a menu of its values: with its name and value on it, or as its mark alone on
 * a line of a list, where the subject says whose it is.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    setting: ReaderSettingData;
    markOnly?: boolean;
    size?: PanelListSize;
    subject?: string;
}>();

const WITH_NAME =
    "h-7 gap-1.5 rounded-button border border-border-2 bg-bg px-2.5 text-field text-text hover:bg-hover focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-focus aria-expanded:bg-sel pointer-coarse:h-8";

const MARK_ONLY =
    "relative justify-center rounded-control hover:bg-sel focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-focus aria-expanded:bg-sel pointer-coarse:after:absolute pointer-coarse:after:-inset-y-2 pointer-coarse:after:inset-x-0";

const MARK_SIZES = { compact: "h-5.5 w-6", normal: "size-7", large: "size-8" };

// ----------[ Composables ]----------

const { choose } = useHostedActions();

// ----------[ Computed ]----------

const current = computed(() => chosenAmong(props.setting.choices));
const value = computed(() => current.value?.label ?? translate("core.frontend.reader.setting_menu.not_set"));

const label = computed(() =>
    props.subject
        ? translate("core.frontend.reader.setting_menu.label_of", {
              setting: props.setting.title,
              subject: props.subject,
              value: value.value,
          })
        : `${props.setting.title}: ${value.value}`,
);
</script>

<template>
    <Menu
        :label="label"
        :align="markOnly ? 'right' : 'left'"
        :keeps-mounted="false"
        :trigger-class="markOnly ? `${MARK_ONLY} ${MARK_SIZES[size ?? 'normal']}` : WITH_NAME"
        sheet-on-phone
        :data-setting-menu="setting.title.toLowerCase()"
    >
        <template #trigger>
            <template v-if="!markOnly">
                <span class="text-text-3">{{ setting.title }}</span>
            </template>
            <template v-if="setting.mark">
                <LevelMark :mark="setting.mark" :level="current?.level ?? null" :is-large="size === 'large'" />
            </template>
            <template v-if="!markOnly">
                {{ value }}
                <Icon name="caret" :size="12" class="text-text-3" />
            </template>
        </template>
        <template #header>
            <p class="m-0 px-3.5 pt-2 text-small text-text-3">{{ setting.title }}</p>
        </template>
        <MenuItem
            v-for="choice in setting.choices"
            :key="choice.label"
            radio
            :checked="choice === current"
            @click="choose(choice.action)"
        >
            <template v-if="setting.mark" #leading>
                <LevelMark :mark="setting.mark" :level="choice.level" />
            </template>
            {{ choice.label }}
            <template v-if="choice.line">
                <span class="block truncate text-small text-text-3">{{ choice.line }}</span>
            </template>
        </MenuItem>
    </Menu>
</template>
