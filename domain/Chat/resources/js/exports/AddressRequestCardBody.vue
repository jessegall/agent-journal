<script setup lang="ts">
import AddressDecisionButtons from "@domain/profiles/exports/AddressDecisionButtons.vue";
import type { AddressRequestCardData } from "@generated/types/chat";

/**
 * What stands under the addresses an agent requested on their card: why it needs them, with Deny and Allow for a user
 * who decides about the profile.
 */

// ----------[ Setup ]----------

defineProps<{
    card: AddressRequestCardData;
}>();
</script>

<template>
    <div class="flex flex-wrap items-center gap-2 px-3 pt-2.5 pb-3" data-address-request>
        <p class="min-w-0 flex-1 basis-48 text-small wrap-anywhere text-text-2" data-address-reason>
            {{ card.request.reason }}
        </p>
        <AddressDecisionButtons :request="card.request" />
    </div>
</template>
