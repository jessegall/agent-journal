<script setup lang="ts">
import { router } from "@inertiajs/vue3";
import SecondaryButton from "@components/button/SecondaryButton.vue";
import Icon from "@components/icon/Icon.vue";
import type { PluginOfferData } from "@generated/types/plugins";
import { translate } from "@shared/translate";
import PluginLine from "./PluginLine.vue";

/**
 * Releases that can be taken to their review, or Installed for one the journal holds already.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    offers: readonly PluginOfferData[];
    stageHref: string;
}>();

// ----------[ Methods ]----------

function review({ source, location, revision, commit }: PluginOfferData): void {
    router.post(props.stageHref, { source, location, revision, commit }, { preserveScroll: true, preserveState: true });
}
</script>

<template>
    <ul data-plugin-offers>
        <template v-for="offer in offers" :key="`${offer.location} ${offer.line}`">
            <PluginLine icon="plug" :name="offer.name" :line="offer.line">
                <template v-if="offer.isInstalled">
                    <span class="flex items-center gap-1.5 text-small text-text-3">
                        <Icon name="tick" :size="13" />
                        {{ translate("plugins.frontend.plugin_offers.installed") }}
                    </span>
                </template>
                <template v-else>
                    <SecondaryButton size="touch" data-plugin-review @click="review(offer)">
                        {{ translate("plugins.frontend.plugin_offers.review") }}
                    </SecondaryButton>
                </template>
            </PluginLine>
        </template>
    </ul>
</template>
