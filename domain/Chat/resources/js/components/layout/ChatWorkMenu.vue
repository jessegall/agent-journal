<script setup lang="ts">
import { computed, useTemplateRef } from "vue";
import ComposerButton from "@components/button/ComposerButton.vue";
import MenuItem from "@components/menu/MenuItem.vue";
import Popover from "@components/menu/Popover.vue";
import type { ChatWorkOptionData } from "@generated/types/chat";
import { translate } from "@shared/translate";
import { useHostedActions } from "@shared/usePageActions";

/**
 * What the agents here may do in a chat shared with another place: a button with the choice that holds, and both in its
 * menu, each with what it opens to the other place.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    options: ChatWorkOptionData[];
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
    </Popover>
</template>
