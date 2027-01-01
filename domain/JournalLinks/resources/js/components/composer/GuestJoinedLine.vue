<script setup lang="ts">
import type { GuestMomentData } from "@generated/types/journallinks";

/**
 * Where a guest joined the conversation: a line across it with the name and from where the guest reads.
 */

// ----------[ Setup ]----------

defineProps<{
    entries: {
        id: string;
        moment: GuestMomentData;
    }[];
}>();
</script>

<template>
    <div>
        <template v-for="entry in entries" :key="entry.id">
            <p class="guest-joined my-3 flex items-center gap-3 text-small text-text-3" data-guest-joined>
                <span class="min-w-0 text-center">
                    <span class="font-medium text-text-2">{{ entry.moment.name }}</span>
                    {{ entry.moment.line }}
                </span>
            </p>
        </template>
    </div>
</template>

<style scoped>
.guest-joined::before,
.guest-joined::after {
    content: "";
    flex: 1;
    border-top: 1px solid var(--color-line);
}
</style>
