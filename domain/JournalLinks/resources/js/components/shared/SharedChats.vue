<script setup lang="ts">
import PageActionButton from "@components/button/PageActionButton.vue";
import SecondaryButton from "@components/button/SecondaryButton.vue";
import Icon from "@components/icon/Icon.vue";
import SettingsEmpty from "@components/settings/SettingsEmpty.vue";
import SettingsItem from "@components/settings/SettingsItem.vue";
import SettingsSection from "@components/settings/SettingsSection.vue";
import type { SharedChatsData } from "@generated/types/journallinks";
import { translate } from "@shared/translate";
import SharedChatLine from "./SharedChatLine.vue";
import SharedInvites from "./SharedInvites.vue";

/**
 * The chats the user shares with other journals and the invites that are still open, with a warning while no other
 * journal reaches this one.
 */

// ----------[ Setup ]----------

defineProps<{
    settingsBlock: SharedChatsData;
}>();

defineOptions({
    inheritAttrs: false,
});
</script>

<template>
    <div data-shared-chats>
        <template v-if="!settingsBlock.isReachable">
            <SettingsItem
                :title="translate('journal-links.frontend.tunnels.no_address')"
                :line="translate('journal-links.frontend.shared.no_invites')"
                data-not-reachable
            >
                <template #lead><Icon name="warning" class="text-tone-warn" /></template>
                <template v-if="settingsBlock.tunnelsHref">
                    <SecondaryButton size="small" :href="settingsBlock.tunnelsHref">
                        {{ translate("journal-links.frontend.shared.tunnels") }}
                    </SecondaryButton>
                </template>
                <template v-else>
                    <span class="text-field text-text-3">{{ translate("journal-links.frontend.shared.ask") }}</span>
                </template>
            </SettingsItem>
        </template>
        <SettingsSection
            :title="translate('journal-links.frontend.shared.title')"
            :count="settingsBlock.chats.length"
        >
            <template #actions>
                <PageActionButton :action="settingsBlock.join" data-join-chat />
                <template v-if="settingsBlock.isReachable">
                    <PageActionButton :action="settingsBlock.invite" is-primary data-invite-someone />
                </template>
                <template v-else>
                    <SecondaryButton size="small" disabled>{{ settingsBlock.invite.label }}</SecondaryButton>
                </template>
            </template>
            <template v-for="chat in settingsBlock.chats" :key="chat.id">
                <SharedChatLine :chat="chat" />
            </template>
            <template v-if="settingsBlock.chats.length === 0">
                <SettingsEmpty :title="translate('journal-links.frontend.shared.none')" />
            </template>
        </SettingsSection>
        <template v-if="settingsBlock.invites.length > 0">
            <SharedInvites :invites="settingsBlock.invites" />
        </template>
    </div>
</template>
