<script setup lang="ts">
import TextLink from "@components/text/TextLink.vue";
import type { DraftingOffData } from "@/generated/types/core";

/**
 * Why no agent can draft the form now, with the link that turns drafting on again.
 */

// ----------[ Setup ]----------

defineProps<{
    draftingOff: DraftingOffData;
}>();
</script>

<template>
    <p class="mb-3 text-small text-text-2" data-creation-drafting-off>
        {{ draftingOff.text }}
        <TextLink :href="draftingOff.link.href">{{ draftingOff.link.label }}</TextLink>
    </p>
</template>
