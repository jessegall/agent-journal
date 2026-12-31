<script setup lang="ts">
import { Link, router } from "@inertiajs/vue3";
import CardFact from "@components/display/CardFact.vue";
import Icon from "@components/icon/Icon.vue";
import Menu from "@components/menu/Menu.vue";
import MenuItem from "@components/menu/MenuItem.vue";
import SwitchCase from "@components/tabs/SwitchCase.vue";
import { translate } from "@shared/translate";
import type { AccountAgentsData } from "@generated/types/agents";

/**
 * The agents at work on an account on one line: none, the one by name, or their number with a menu of their names.
 */

// ----------[ Setup ]----------

defineProps<{
    agents: AccountAgentsData;
}>();
</script>

<template>
    <CardFact :label="translate('agents.frontend.account_card.at_work')">
        <SwitchCase :value="Math.min(agents.working.length, 2)">
            <template #0>
                <span class="text-text-3" data-none-at-work>{{ agents.line }}</span>
            </template>
            <template #1>
                <template v-for="agent in agents.working" :key="agent.href">
                    <Link :href="agent.href" :title="agent.name" class="hover:underline">{{ agent.name }}</Link>
                </template>
            </template>
            <template #2>
                <Menu :label="translate('agents.frontend.account_card.at_work')" look="value">
                    <template #trigger>
                        <span class="truncate">{{ agents.line }}</span>
                        <Icon name="caret" :size="12" class="text-text-3" />
                    </template>
                    <template v-for="agent in agents.working" :key="agent.href">
                        <MenuItem @click="router.visit(agent.href)">{{ agent.name }}</MenuItem>
                    </template>
                </Menu>
            </template>
        </SwitchCase>
    </CardFact>
</template>
