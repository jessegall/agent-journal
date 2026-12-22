<script setup lang="ts">
import type { PluginAddIncludedPage } from "@generated/types/plugins";
import { translate } from "@shared/translate";
import PluginAddFrame from "../../components/PluginAddFrame.vue";
import PluginOffers from "../../components/PluginOffers.vue";
import PluginSection from "../../components/PluginSection.vue";
import { usePluginRefusal } from "../../composables/pluginRefusal";

/**
 * Adds a plugin the journal ships.
 */

// ----------[ Setup ]----------

defineProps<Required<PluginAddIncludedPage>>();

// ----------[ Composables ]----------

const refusal = usePluginRefusal();
</script>

<template>
    <PluginAddFrame v-bind="{ title, breadcrumbs, ways, toReview, refusal }">
        <PluginSection :title="translate('plugins.frontend.add_included.title')" :count="included.length">
            <PluginOffers :offers="included" :stage-href="stageHref" />
        </PluginSection>
    </PluginAddFrame>
</template>
