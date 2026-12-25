<script setup lang="ts">
import GhostButton from "@components/button/GhostButton.vue";
import PageActionButton from "@components/button/PageActionButton.vue";
import SecondaryButton from "@components/button/SecondaryButton.vue";
import Icon from "@components/icon/Icon.vue";
import type { SharedChatsData } from "@generated/types/journallinks";
import { translate } from "@shared/translate";
import OpenInvites from "../invite/OpenInvites.vue";
import SharedChatLine from "./SharedChatLine.vue";

/**
 * The chats the user shares with other journals and the invites that are still open, with a warning while no other
 * journal reaches this one.
 */

// ----------[ Setup ]----------

defineProps<{
    settingsBlock: SharedChatsData;
}>();
</script>

<template>
    <div class="flex flex-col gap-7.5 px-settings pt-5.5 pb-4" data-shared-chats>
        <template v-if="!settingsBlock.isReachable">
            <div
                class="flex min-h-13 items-center gap-3 rounded-card border border-border-2 bg-raised py-2 pr-2.5 pl-3.5 text-body"
                data-not-reachable
            >
                <Icon name="warning" class="text-tone-warn" />
                <div class="min-w-0 flex-1">
                    <b class="block font-medium text-text">
                        {{ translate("journal-links.frontend.tunnels.no_address") }}
                    </b>
                    <small class="block text-field text-text-3">
                        {{ translate("journal-links.frontend.shared.no_invites") }}
                    </small>
                </div>
                <template v-if="settingsBlock.tunnelsHref">
                    <SecondaryButton :href="settingsBlock.tunnelsHref">
                        {{ translate("journal-links.frontend.shared.tunnels") }}
                    </SecondaryButton>
                </template>
                <template v-else>
                    <span class="text-text-3">{{ translate("journal-links.frontend.shared.ask") }}</span>
                </template>
            </div>
        </template>
        <section :aria-label="translate('journal-links.frontend.shared.title')">
            <header class="flex min-h-8 items-center gap-2 border-b border-border pb-1.5">
                <h3 class="flex-1 text-body font-semibold text-text">
                    {{ translate("journal-links.frontend.shared.title") }}
                    <span class="pl-1 font-normal text-text-3">{{ settingsBlock.chats.length || "" }}</span>
                </h3>
                <PageActionButton :action="settingsBlock.join" data-join-chat />
                <template v-if="settingsBlock.isReachable">
                    <PageActionButton :action="settingsBlock.invite" is-primary data-invite-someone />
                </template>
                <template v-else>
                    <GhostButton size="small" disabled>{{ settingsBlock.invite.label }}</GhostButton>
                </template>
            </header>
            <template v-for="chat in settingsBlock.chats" :key="chat.id">
                <SharedChatLine :chat="chat" />
            </template>
            <template v-if="settingsBlock.chats.length === 0">
                <p class="flex min-h-18 items-center border-b border-line text-body font-medium text-text">
                    {{ translate("journal-links.frontend.shared.none") }}
                </p>
            </template>
        </section>
        <template v-if="settingsBlock.invites.length > 0">
            <OpenInvites :invites="settingsBlock.invites" />
        </template>
    </div>
</template>
