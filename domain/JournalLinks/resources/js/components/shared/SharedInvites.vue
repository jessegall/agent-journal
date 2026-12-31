<script setup lang="ts">
import SecondaryButton from "@components/button/SecondaryButton.vue";
import SettingsItem from "@components/settings/SettingsItem.vue";
import SettingsSection from "@components/settings/SettingsSection.vue";
import type { JournalInviteItemData } from "@generated/types/journallinks";
import { translate } from "@shared/translate";
import { useNow } from "@shared/useNow";
import { untilTime } from "../../composables/inviteTime";
import { useInviteWithdrawal } from "../../composables/inviteWithdrawal";

/**
 * The invites of the user that still work, among the shared chats, each with the way to take it back.
 */

// ----------[ Setup ]----------

defineProps<{
    invites: readonly JournalInviteItemData[];
}>();

// ----------[ Composables ]----------

const now = useNow();
const { withdrawing, withdraw } = useInviteWithdrawal();
</script>

<template>
    <SettingsSection :title="translate('journal-links.frontend.invite.open')" :count="invites.length" data-open-invites>
        <template v-for="invite in invites" :key="invite.id">
            <SettingsItem :title="invite.label" :line="untilTime(invite.expiresAt, now)" data-open-invite>
                <SecondaryButton size="small" :pending="withdrawing === invite.id" @click="withdraw(invite)">
                    {{ translate("journal-links.frontend.invite.withdraw") }}
                </SecondaryButton>
            </SettingsItem>
        </template>
    </SettingsSection>
</template>
