<script setup lang="ts">
import { Link } from "@inertiajs/vue3";
import { ref } from "vue";
import EmptyState from "@components/feedback/EmptyState.vue";
import SecondaryButton from "@components/button/SecondaryButton.vue";
import Icon from "@components/icon/Icon.vue";
import { translate } from "@shared/translate";
import type { ChatIntegrationsData, ChatRepositoryPickerData } from "@generated/types/integrations";
import ChatAccountRow from "./ChatAccountRow.vue";
import ChatRepositories from "./ChatRepositories.vue";
import ChatRepositoryPicker from "./ChatRepositoryPicker.vue";
import NotLimitedDialog from "./NotLimitedDialog.vue";

/**
 * What the agents of a chat may use: each account with its control, and below them the one list of repositories the chat
 * has. Add opens the repositories to pick from in the place of the card.
 */

// ----------[ Setup ]----------

defineProps<{
    integrations?: ChatIntegrationsData;
    picker?: ChatRepositoryPickerData;
}>();

defineOptions({
    inheritAttrs: false,
});

// ----------[ State ]----------

const isPicking = ref(false);
const showsNotLimited = ref(false);
</script>

<template>
    <template v-if="integrations && isPicking">
        <ChatRepositoryPicker
            :picker="picker"
            :count="integrations.repositories.length"
            :manage-href="integrations.manageHref"
            @close="isPicking = false"
        />
    </template>
    <template v-else-if="integrations">
        <div class="flex min-h-full flex-col @container" data-chat-integrations>
            <template v-if="integrations.accounts.length === 0">
                <EmptyState
                    density="panel"
                    icon="connections"
                    :title="translate('integrations.frontend.chat_panel.empty.title')"
                    :text="translate('integrations.frontend.chat_panel.empty.text')"
                />
                <div class="flex justify-center pb-4">
                    <Link :href="integrations.manageHref" class="text-small text-brand-text hover:underline">
                        {{ translate("integrations.frontend.chat_panel.empty.action") }}
                    </Link>
                </div>
            </template>
            <template v-else>
                <div class="flex flex-1 flex-col gap-4 p-4">
                    <ul class="m-0 list-none divide-y divide-line rounded-card border border-border p-0">
                        <template v-if="integrations.isOnComputer">
                            <li class="flex items-center gap-3 px-3 py-2.5" data-own-computer>
                                <span
                                    class="grid size-8 flex-none place-items-center rounded-control bg-bg-2 text-text-2"
                                >
                                    <Icon name="laptop" />
                                </span>
                                <span class="min-w-0 flex-1">
                                    <span class="block truncate text-field font-medium text-text">
                                        {{ translate("integrations.frontend.chat_panel.own_computer") }}
                                    </span>
                                    <span class="block truncate text-small text-text-3">
                                        {{ translate("integrations.frontend.chat_panel.own_computer_line") }}
                                    </span>
                                </span>
                                <span class="flex-none text-small text-text-2">
                                    {{ translate("integrations.frontend.chat_panel.no_limit") }}
                                </span>
                            </li>
                        </template>
                        <template v-for="account in integrations.accounts" :key="account.key">
                            <ChatAccountRow :account="account" />
                        </template>
                    </ul>
                    <template v-if="integrations.hasRepositories">
                        <ChatRepositories
                            :repositories="integrations.repositories"
                            :empty-note="integrations.emptyNote"
                            :can-add="integrations.canAdd"
                            @add="isPicking = true"
                        />
                    </template>
                    <Link
                        :href="integrations.manageHref"
                        class="self-start text-small text-brand-text hover:underline"
                        data-chat-integrations-manage
                    >
                        {{ translate("integrations.frontend.chat_panel.manage") }}
                    </Link>
                </div>
                <template v-if="integrations.hasRepositories">
                    <footer class="flex items-center gap-2 border-t border-line px-4 py-2.5 text-small text-text-3">
                        <span class="min-w-0 flex-1 truncate">
                            <b class="font-medium text-text">
                                {{ translate("integrations.frontend.chat_panel.not_limited.title") }}
                            </b>
                            · {{ translate("integrations.frontend.chat_panel.not_limited.line") }}
                        </span>
                        <SecondaryButton size="small" data-not-limited @click="showsNotLimited = true">
                            {{ translate("integrations.frontend.chat_panel.more") }}
                        </SecondaryButton>
                    </footer>
                </template>
            </template>
        </div>
        <NotLimitedDialog :open="showsNotLimited" @close="showsNotLimited = false" />
    </template>
</template>
