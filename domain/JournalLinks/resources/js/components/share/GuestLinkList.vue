<script setup lang="ts">
import GhostButton from "@components/button/GhostButton.vue";
import PageActionButton from "@components/button/PageActionButton.vue";
import type { GuestRowData } from "@generated/types/journallinks";
import { shortMoment } from "@shared/format";
import { translate } from "@shared/translate";

/**
 * The guest links of a chat that stand, each with who holds it, until when, and the way to end it.
 */

// ----------[ Setup ]----------

defineProps<{
    guests: GuestRowData[];
    places: number;
}>();

const emit = defineEmits<{
    replace: [id: string];
}>();

// ----------[ Methods ]----------

function lineOf(guest: GuestRowData): string {
    const values = { role: guest.role, time: shortMoment(guest.until, new Date()) };

    if (!guest.isJoined) return translate("journal-links.frontend.guest.unused_line", values);

    const state = guest.isOnline
        ? translate("journal-links.frontend.guest.online")
        : translate("journal-links.frontend.guest.offline");

    return translate("journal-links.frontend.guest.joined_line", { ...values, state });
}
</script>

<template>
    <div data-guest-list>
        <p class="m-0 pb-1 text-right text-small text-text-3">
            {{ translate("journal-links.frontend.guest.of", { count: guests.length, places }) }}
        </p>
        <ul class="m-0 list-none p-0">
            <template v-for="guest in guests" :key="guest.id">
                <li class="flex items-center gap-3 border-b border-line py-2.5" data-guest-row>
                    <div class="min-w-0 flex-1">
                        <p class="m-0 truncate text-field font-medium text-text">{{ guest.name }}</p>
                        <p class="m-0 truncate text-small text-text-3">{{ lineOf(guest) }}</p>
                    </div>
                    <template v-if="!guest.isJoined">
                        <GhostButton data-guest-replace @click="emit('replace', guest.id)">
                            {{ translate("journal-links.frontend.guest.replace") }}
                        </GhostButton>
                    </template>
                    <PageActionButton :action="guest.end" is-outlined />
                </li>
            </template>
        </ul>
    </div>
</template>
