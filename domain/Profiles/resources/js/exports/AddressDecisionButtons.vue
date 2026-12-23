<script setup lang="ts">
import PageActionButton from "@components/button/PageActionButton.vue";
import type { AddressRequestData } from "@generated/types/profiles";

/**
 * Deny and Allow for addresses an agent requested; nothing for a viewer who does not decide, and once it is decided.
 */

// ----------[ Setup ]----------

defineProps<{
    request: AddressRequestData;
}>();
</script>

<template>
    <template v-if="request.allow && request.deny">
        <span class="flex gap-2">
            <PageActionButton :action="request.deny" data-address-deny />
            <PageActionButton :action="request.allow" is-primary data-address-allow />
        </span>
    </template>
</template>
