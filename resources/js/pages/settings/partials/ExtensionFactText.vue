<script setup lang="ts">
import BaseButton from "@components/button/BaseButton.vue";
import { useFold } from "@/composables/useFold";
import type { ExtensionFactData } from "@/generated/types/core";

/**
 * A text for agents that a version of an extension brings, by its name; it opens in place.
 */

// ----------[ Setup ]----------

defineProps<{
    text: ExtensionFactData["texts"][number];
}>();

// ----------[ Composables ]----------

const { isOpen, contentId, toggle } = useFold();
</script>

<template>
    <BaseButton class="mr-3 text-text underline" :aria-expanded="isOpen" :aria-controls="contentId" @click="toggle">
        {{ text.name }}
    </BaseButton>
    <template v-if="isOpen">
        <p :id="contentId" v-text="text.text" class="my-1 whitespace-pre-wrap text-text-2" />
    </template>
</template>
