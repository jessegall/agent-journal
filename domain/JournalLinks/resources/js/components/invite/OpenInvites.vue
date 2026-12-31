<script setup lang="ts">
import SecondaryButton from "@components/button/SecondaryButton.vue";
import type { JournalInviteItemData } from "@generated/types/journallinks";
import { translate } from "@shared/translate";
import { useNow } from "@shared/useNow";
import { untilTime } from "../../composables/inviteTime";
import { useInviteWithdrawal } from "../../composables/inviteWithdrawal";

/**
 * The invites of the user that still work, each with the way to take it back.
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
    <section class="flex flex-col gap-1.5" data-open-invites>
        <div class="flex items-center justify-between text-small text-text-2">
            <span>{{ translate("journal-links.frontend.invite.open") }}</span>
            <span>{{ invites.length }}</span>
        </div>
        <ul class="m-0 flex list-none flex-col divide-y divide-border rounded-card border border-border p-0">
            <template v-for="invite in invites" :key="invite.id">
                <li class="flex items-center gap-3 px-3 py-2" data-open-invite>
                    <div class="flex min-w-0 flex-1 flex-col">
                        <span class="truncate text-field text-text">{{ invite.label }}</span>
                        <span class="text-small text-text-3">{{ untilTime(invite.expiresAt, now) }}</span>
                    </div>
                    <SecondaryButton size="small" :pending="withdrawing === invite.id" @click="withdraw(invite)">
                        {{ translate("journal-links.frontend.invite.withdraw") }}
                    </SecondaryButton>
                </li>
            </template>
        </ul>
    </section>
</template>
