<script setup lang="ts">
import { Link, router } from "@inertiajs/vue3";
import { computed } from "vue";
import DriverMark from "@components/icon/DriverMark.vue";
import Menu from "@components/menu/Menu.vue";
import MenuItem from "@components/menu/MenuItem.vue";
import { translate } from "@shared/translate";
import type { AccountAgentsData, AccountCardData } from "@generated/types/agents";
import CardFact from "@components/display/CardFact.vue";

/**
 * How many agents are on an account, and the names of those at work now, each a link to its agent. With more than three
 * the rest stands in a menu.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    agents: AccountAgentsData;
    mark: AccountCardData["mark"];
}>();

const SHOWN = 3;

// ----------[ Computed ]----------

const shown = computed(() => props.agents.working.slice(0, SHOWN));
const others = computed(() => props.agents.working.slice(SHOWN));
</script>

<template>
    <CardFact :label="translate('agents.frontend.account_card.agents')">{{ agents.line }}</CardFact>
    <template v-if="shown.length > 0">
        <div class="relative flex w-fit flex-wrap gap-1 py-1" data-account-agents>
            <template v-for="agent in shown" :key="agent.href">
                <Link
                    :href="agent.href"
                    :title="agent.name"
                    class="inline-flex h-6 max-w-43 items-center gap-1.5 rounded-full bg-chip px-2.5 text-small text-text hover:bg-hover focus-visible:outline-2 focus-visible:outline-focus"
                >
                    <DriverMark :mark="mark" :size="12" />
                    <span class="truncate">{{ agent.name }}</span>
                </Link>
            </template>
            <template v-if="others.length > 0">
                <Menu :label="translate('agents.frontend.account_agents.more')" align="left">
                    <template #trigger>
                        <span class="inline-flex h-6 items-center rounded-full bg-chip px-2.5 text-small text-text">
                            +{{ others.length }}
                        </span>
                    </template>
                    <template v-for="agent in others" :key="agent.href">
                        <MenuItem @click="router.visit(agent.href)">{{ agent.name }}</MenuItem>
                    </template>
                </Menu>
            </template>
        </div>
    </template>
</template>
