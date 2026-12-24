<script setup lang="ts">
import SecondaryButton from "@components/button/SecondaryButton.vue";
import Icon from "@components/icon/Icon.vue";
import SectionLine from "@components/list/SectionLine.vue";
import type { PluginOfferData } from "@generated/types/plugins";
import { translate } from "@shared/translate";
import { usePluginSend } from "../composables/pluginSend";

/**
 * Releases that can be taken to their review, or Installed for one the journal holds already.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    offers: readonly PluginOfferData[];
    stageHref: string;
}>();

// ----------[ Composables ]----------

const send = usePluginSend();

// ----------[ Methods ]----------

function review({ source, location, revision, commit }: PluginOfferData): void {
    send(props.stageHref, { source, location, revision, commit });
}
</script>

<template>
    <ul data-plugin-offers>
        <template v-for="offer in offers" :key="`${offer.location} ${offer.line}`">
            <SectionLine icon="plug" :name="offer.name" :line="offer.line">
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
            </SectionLine>
        </template>
    </ul>
</template>
