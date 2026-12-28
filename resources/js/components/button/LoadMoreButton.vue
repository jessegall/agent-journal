<script setup lang="ts">
import BaseButton from "@components/button/BaseButton.vue";
import { translate } from "@shared/translate";

/**
 * The line under a list that loads the next records.
 */
</script>

<template>
    <BaseButton
        class="block w-full px-4 py-2.5 text-center text-small text-text-3 hover:bg-hover hover:text-text focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-focus"
    >
        {{ translate("core.frontend.words.load_more") }}
    </BaseButton>
</template>
