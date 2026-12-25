<script setup lang="ts">
import { computed, useTemplateRef } from "vue";
import ComposerButton from "@components/button/ComposerButton.vue";
import MenuItem from "@components/menu/MenuItem.vue";
import MenuSeparator from "@components/menu/MenuSeparator.vue";
import PageActionMenuItem from "@components/menu/PageActionMenuItem.vue";
import Popover from "@components/menu/Popover.vue";
import type { PageActionData } from "@/generated/types/core";
import type { ChatWorkOptionData } from "@generated/types/chat";
import { translate } from "@shared/translate";
import { useHostedActions } from "@shared/usePageActions";

/**
 * What the agents here may do in a chat shared with another place: a button with the choice that holds, and both in its
 * menu, each with what it opens to the other place, and below them the way to its settings.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    options: ChatWorkOptionData[];
    settings: PageActionData[];
}>();

// ----------[ Composables ]----------

const { choose } = useHostedActions();

// ----------[ State ]----------

const popover = useTemplateRef<InstanceType<typeof Popover>>("popover");

// ----------[ Computed ]----------

const chosen = computed(() => props.options.find((option) => option.isChosen));

// ----------[ Methods ]----------

function pick(option: ChatWorkOptionData): void {
    popover.value?.close();

    if (!option.isChosen) choose(option.action);
}
</script>

<template>
    <Popover
        ref="popover"
        :label="translate('chat.frontend.connection.agents_here')"
        align="right"
        side="above"
        :width="240"
    >
        <template #trigger="{ open, toggle, panelId }">
            <ComposerButton
                :label="chosen?.action.label ?? ''"
                :expanded="open"
                :panel-id="panelId"
                data-chat-work
                @click="toggle"
            />
        </template>
        <p class="m-0 px-3 pt-2 pb-1 text-small text-text-3">{{ translate("chat.frontend.connection.agents_here") }}</p>
        <template v-for="option in options" :key="option.action.label">
            <MenuItem radio :checked="option.isChosen" @click="pick(option)">
                <span class="block truncate">{{ option.action.label }}</span>
                <template v-if="option.line">
                    <span class="block text-small font-normal whitespace-normal text-text-3">{{ option.line }}</span>
                </template>
            </MenuItem>
        </template>
        <template v-if="settings.length > 0">
            <MenuSeparator />
            <template v-for="setting in settings" :key="setting.label">
                <PageActionMenuItem :action="setting" data-chat-work-settings />
            </template>
        </template>
    </Popover>
</template>
