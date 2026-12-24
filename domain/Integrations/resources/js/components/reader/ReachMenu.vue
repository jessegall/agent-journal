<script setup lang="ts">
import Icon from "@components/icon/Icon.vue";
import Menu from "@components/menu/Menu.vue";
import MenuItem from "@components/menu/MenuItem.vue";
import { translate } from "@shared/translate";
import { useHostedActions } from "@shared/usePageActions";
import type { ReaderChoiceData } from "@generated/types/core";

/**
 * Where an integration is used, as plain words that open a menu of its own chat and every chat; choosing one saves it.
 */

// ----------[ Setup ]----------

defineProps<{
    usedIn: string;
    reaches: ReaderChoiceData[];
}>();

const LABEL = translate("integrations.frontend.overview.used_in");

const TRIGGER =
    "h-6 max-w-full gap-1 rounded-control px-2 text-field text-text hover:bg-hover focus-visible:outline-2 focus-visible:outline-offset-1 focus-visible:outline-focus aria-expanded:bg-sel pointer-coarse:h-8";

// ----------[ Composables ]----------

const { choose } = useHostedActions();
</script>

<template>
    <Menu
        class="-ml-2 min-w-0"
        :label="LABEL"
        align="left"
        :keeps-mounted="false"
        :trigger-class="TRIGGER"
        sheet-on-phone
        data-integration-reach
    >
        <template #trigger>
            <span class="truncate">{{ usedIn }}</span>
            <Icon name="caret" :size="12" class="text-text-3" />
        </template>
        <MenuItem
            v-for="reach in reaches"
            :key="reach.label"
            radio
            :checked="reach.isCurrent"
            @click="choose(reach.action)"
        >
            {{ reach.label }}
        </MenuItem>
    </Menu>
</template>
