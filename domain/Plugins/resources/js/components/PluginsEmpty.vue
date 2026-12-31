<script setup lang="ts">
import PrimaryButton from "@components/button/PrimaryButton.vue";
import IconTile from "@components/icon/IconTile.vue";
import { translate } from "@shared/translate";

/**
 * The list of a journal without plugins: the way to add one, and those that come with the journal.
 */

// ----------[ Setup ]----------

defineProps<{
    addHref: string;
}>();
</script>

<template>
    <div class="flex flex-1 flex-col items-center justify-center gap-3 m-4" data-plugins-empty>
        <IconTile icon="plug" />
        <p class="m-0 font-semibold text-text">{{ translate("plugins.frontend.index.none") }}</p>
        <PrimaryButton :href="addHref">{{ translate("plugins.frontend.index.add") }}</PrimaryButton>
        <slot />
    </div>
</template>
