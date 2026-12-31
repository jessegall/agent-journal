<script setup lang="ts">
import { computed } from "vue";
import type { PluginAddIncludedPage } from "@generated/types/plugins";
import { translate } from "@shared/translate";
import PluginAddFrame from "../../components/PluginAddFrame.vue";
import PluginOffers from "../../components/PluginOffers.vue";
import PluginSection from "../../components/PluginSection.vue";
import { usePluginRefusal } from "../../composables/pluginRefusal";

/**
 * Adds a plugin the journal includes.
 */

// ----------[ Setup ]----------

const props = defineProps<PluginAddIncludedPage>();

// ----------[ Composables ]----------

const flashed = usePluginRefusal();

// ----------[ Computed ]----------

const refusal = computed(() => flashed.value ?? props.listing.refusal);
</script>

<template>
    <PluginAddFrame v-bind="{ title, breadcrumbs, ways, toReview, refusal }">
        <PluginSection :title="translate('plugins.frontend.add_included.title')" :count="listing.offers.length">
            <PluginOffers :offers="listing.offers" :stage-href="stageHref" />
        </PluginSection>
    </PluginAddFrame>
</template>
