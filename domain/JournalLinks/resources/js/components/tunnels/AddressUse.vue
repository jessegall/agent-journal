<script setup lang="ts">
import StateBadge from "@components/feedback/StateBadge.vue";
import type { AddressUseData } from "@generated/types/journallinks";

/**
 * Something that uses the public address, with whether it works now.
 */

// ----------[ Setup ]----------

defineProps<{
    use: AddressUseData;
}>();
</script>

<template>
    <div class="flex min-h-13 items-center gap-4 border-b border-line py-2 text-body" data-address-use>
        <div class="min-w-0 flex-1">
            <b class="block font-medium text-text">{{ use.name }}</b>
            <small class="block text-field text-text-3">{{ use.line }}</small>
        </div>
        <StateBadge :label="use.state" :tone="use.tone" is-quiet />
    </div>
</template>
