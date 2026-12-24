<script setup lang="ts">
import { router } from "@inertiajs/vue3";
import { ref } from "vue";
import SecondaryButton from "@components/button/SecondaryButton.vue";
import type { JournalInviteItemData } from "@generated/types/journallinks";
import { withdraw } from "@generated/routes/journal-invites";
import { translate } from "@shared/translate";
import { useNow } from "@shared/useNow";
import { untilTime } from "../../composables/inviteTime";

/**
 * The invites of the user that still work, each with the way to take it back.
 */

// ----------[ Setup ]----------

defineProps<{
    invites: readonly JournalInviteItemData[];
}>();

// ----------[ State ]----------

const withdrawing = ref<string | null>(null);

// ----------[ Composables ]----------

const now = useNow();

// ----------[ Methods ]----------

function takeBack(invite: JournalInviteItemData): void {
    withdrawing.value = invite.id;

    router.post(
        withdraw.url({ invite: invite.id }),
        {},
        {
            preserveScroll: true,
            preserveState: true,
            onFinish: () => (withdrawing.value = null),
        },
    );
}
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
                    <SecondaryButton size="small" :pending="withdrawing === invite.id" @click="takeBack(invite)">
                        {{ translate("journal-links.frontend.invite.withdraw") }}
                    </SecondaryButton>
                </li>
            </template>
        </ul>
    </section>
</template>
