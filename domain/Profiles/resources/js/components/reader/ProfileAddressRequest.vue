<script setup lang="ts">
import type { AddressRequestData } from "@generated/types/profiles";
import AddressDecisionButtons from "../../exports/AddressDecisionButtons.vue";
import { useProfileWords } from "../../composables/profileWords";

/**
 * Addresses an agent requested for the profile, below those that are open: which, who and why, with Deny and Allow for
 * a user who decides about the profile.
 */

// ----------[ Setup ]----------

defineProps<{
    request: AddressRequestData;
}>();

// ----------[ Composables ]----------

const word = useProfileWords();
</script>

<template>
    <li class="flex flex-wrap items-center gap-2 rounded-control px-1 py-1.5" data-profile-address-request>
        <span class="flex min-w-0 flex-1 basis-48 flex-col">
            <span class="flex items-center gap-2">
                <code class="min-w-0 truncate text-small text-text">{{ request.addresses.join(", ") }}</code>
                <span class="text-small text-tone-warn">
                    {{ word("profile_addresses.waiting") }}
                </span>
            </span>
            <span class="text-small wrap-anywhere text-text-3">{{ request.requesterName }} · {{ request.reason }}</span>
        </span>
        <AddressDecisionButtons :request="request" />
    </li>
</template>
