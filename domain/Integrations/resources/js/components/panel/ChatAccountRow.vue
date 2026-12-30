<script setup lang="ts">
import SecondaryButton from "@components/button/SecondaryButton.vue";
import Icon from "@components/icon/Icon.vue";
import SiteIcon from "@components/icon/SiteIcon.vue";
import { useHostedActions } from "@shared/usePageActions";
import type { ChatIntegrationData } from "@generated/types/integrations";
import AccessControl from "../access/AccessControl.vue";

/**
 * One account in the Integrations card of a chat: what it is, and what the agents there may do with it. The control stands
 * under the name where the card is narrow.
 */

// ----------[ Setup ]----------

defineProps<{
    account: ChatIntegrationData;
}>();

// ----------[ Composables ]----------

const { choose } = useHostedActions();
</script>

<template>
    <li
        class="flex flex-wrap items-center gap-x-3 gap-y-2 px-3 py-2.5"
        :data-chat-account="account.key"
        :data-access="account.access"
    >
        <div class="flex min-w-32 flex-1 items-center gap-3" :class="{ 'opacity-60': account.isOff }">
            <span class="picture-tile grid size-8 flex-none place-items-center rounded-control bg-bg-2 text-text-2">
                <template v-if="account.image">
                    <SiteIcon :address="account.image" />
                </template>
                <template v-else>
                    <Icon :name="account.icon" />
                </template>
            </span>
            <span class="min-w-0">
                <span class="block truncate text-field font-medium text-text">{{ account.name }}</span>
                <span
                    class="block truncate text-small"
                    :class="account.needsViewer ? 'text-tone-warn' : 'text-text-3'"
                    data-account-line
                >
                    {{ account.line }}
                </span>
            </span>
        </div>
        <template v-if="account.choices.length > 0">
            <AccessControl
                :label="`${account.name} ${account.line}`"
                :choices="account.choices"
                fills
                class="w-full @min-[400px]:w-auto"
            />
        </template>
        <template v-else>
            <template v-if="!account.needsViewer">
                <span class="flex-none text-small text-text-2">{{ account.access }}</span>
            </template>
            <template v-if="account.action">
                <SecondaryButton size="small" data-account-action @click="choose(account.action)">
                    {{ account.action.label }}
                </SecondaryButton>
            </template>
        </template>
    </li>
</template>
