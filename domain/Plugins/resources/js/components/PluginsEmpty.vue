<script setup lang="ts">
import PrimaryButton from "@components/button/PrimaryButton.vue";
import IconTile from "@components/icon/IconTile.vue";
import type { PluginOfferData } from "@generated/types/plugins";
import { translate } from "@shared/translate";
import PluginOffers from "./PluginOffers.vue";

/**
 * The list of a journal without plugins: the way to add one, and those that come with the journal.
 */

// ----------[ Setup ]----------

defineProps<{
    addHref: string;
    included: readonly PluginOfferData[];
    stageHref: string;
}>();
</script>

<template>
    <div class="flex flex-1 flex-col items-center justify-center gap-3 p-4" data-plugins-empty>
        <IconTile icon="plug" />
        <p class="m-0 font-semibold text-text">{{ translate("plugins.frontend.index.none") }}</p>
        <PrimaryButton :href="addHref">{{ translate("plugins.frontend.index.add") }}</PrimaryButton>
        <template v-if="included.length > 0">
            <div class="mt-6 w-full max-w-130 rounded-card border border-border-2 px-3.5 py-1">
                <PluginOffers :offers="included" :stage-href="stageHref" />
            </div>
        </template>
    </div>
</template>
