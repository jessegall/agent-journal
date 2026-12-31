<script setup lang="ts">
import { computed } from "vue";
import CardFact from "@components/display/CardFact.vue";
import Icon from "@components/icon/Icon.vue";
import Menu from "@components/menu/Menu.vue";
import MenuItem from "@components/menu/MenuItem.vue";
import MenuSeparator from "@components/menu/MenuSeparator.vue";
import { useHostedActions } from "@shared/usePageActions";
import { chosenAmong } from "@shared/askedActions";
import { translate } from "@shared/translate";
import type { AccountCardData } from "@generated/types/agents";
import type { ReaderSettingData } from "@/generated/types/core";

/**
 * Who may use an account on one line; its owner chooses them in the line's menu.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    audience: string;
    sharing: AccountCardData["sharing"];
}>();

// ----------[ Composables ]----------

const { choose } = useHostedActions();

// ----------[ Computed ]----------

const users = computed(() => (props.sharing && !props.sharing.isForEveryone ? props.sharing.users : []));

// ----------[ Methods ]----------

function isAllowed(user: ReaderSettingData): boolean {
    return chosenAmong(user.choices) === user.choices[0];
}

function toggle(user: ReaderSettingData): void {
    const next = user.choices[isAllowed(user) ? 1 : 0];

    if (next) choose(next.action, undefined, user.title);
}
</script>

<template>
    <CardFact :label="translate('agents.frontend.account_card.available_to')">
        <template v-if="sharing">
            <Menu :label="sharing.everyone.title" look="value">
                <template #trigger>
                    <span class="truncate">{{ audience }}</span>
                    <Icon name="caret" :size="12" class="text-text-3" />
                </template>
                <template v-for="choice in sharing.everyone.choices" :key="choice.label">
                    <MenuItem
                        radio
                        :checked="chosenAmong(sharing.everyone.choices) === choice"
                        data-account-everyone
                        @click="choose(choice.action, undefined, sharing.everyone.title)"
                    >
                        {{ choice.label }}
                    </MenuItem>
                </template>
                <template v-if="users.length > 0">
                    <MenuSeparator />
                </template>
                <template v-for="user in users" :key="user.title">
                    <MenuItem :checked="isAllowed(user)" data-account-user @click="toggle(user)">
                        {{ user.title }}
                    </MenuItem>
                </template>
            </Menu>
        </template>
        <template v-else>{{ audience }}</template>
    </CardFact>
</template>
