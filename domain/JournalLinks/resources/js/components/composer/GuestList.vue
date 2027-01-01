<script setup lang="ts">
import PageActionButton from "@components/button/PageActionButton.vue";
import StateBadge from "@components/feedback/StateBadge.vue";
import Icon from "@components/icon/Icon.vue";
import type { GuestListData } from "@generated/types/journallinks";
import { shortMoment } from "@shared/format";
import { translate } from "@shared/translate";

/**
 * The guests who joined a chat, above its message box: who, whether online, until when and what they may do.
 */

// ----------[ Setup ]----------

defineProps<{
    content: GuestListData;
}>();

// ----------[ Methods ]----------

function untilOf(until: string): string {
    return translate("journal-links.frontend.guest.until", { time: shortMoment(until, new Date()) });
}

function presenceOf(isOnline: boolean): string {
    return isOnline
        ? translate("journal-links.frontend.guest.online")
        : translate("journal-links.frontend.guest.offline");
}
</script>

<template>
    <div>
        <ul class="@container m-0 list-none rounded-xl border border-line bg-chip p-0" data-guests-above>
            <template v-for="guest in content.guests" :key="guest.id">
                <li
                    class="flex items-center gap-3 border-line px-3 py-2 text-small not-first:border-t"
                    data-guest-above
                >
                    <Icon name="eye" :size="14" class="flex-none text-text-3" />
                    <span class="min-w-0 flex-1 truncate font-medium text-text">{{ guest.name }}</span>
                    <StateBadge :label="presenceOf(guest.isOnline)" :tone="guest.isOnline ? 'good' : 'waiting'" />
                    <span class="flex-none text-text-3 @max-md:hidden">{{ untilOf(guest.until) }}</span>
                    <span class="flex-none text-text-3 @max-md:hidden">{{ guest.role }}</span>
                    <template v-if="content.canEnd">
                        <PageActionButton :action="guest.end" is-outlined />
                    </template>
                </li>
            </template>
        </ul>
        <template v-for="notice in content.notices" :key="notice">
            <p class="m-0 px-3 pt-1.5 text-small text-text-3" data-guest-notice>{{ notice }}</p>
        </template>
    </div>
</template>
