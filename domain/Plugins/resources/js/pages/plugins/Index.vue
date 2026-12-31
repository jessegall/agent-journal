<script setup lang="ts">
import PrimaryButton from "@components/button/PrimaryButton.vue";
import Icon from "@components/icon/Icon.vue";
import type { ListFiltersData, ListFrameData, ListResultsData } from "@generated/types/core";
import type { PluginListItemData, PluginOfferData } from "@generated/types/plugins";
import ListPageLayout from "@layouts/ListPageLayout.vue";
import { translate } from "@shared/translate";
import PluginItems from "../../components/PluginItems.vue";
import PluginRefusal from "../../components/PluginRefusal.vue";
import PluginsClosed from "../../components/PluginsClosed.vue";
import PluginOffers from "../../components/PluginOffers.vue";
import PluginsEmpty from "../../components/PluginsEmpty.vue";
import { usePluginRefusal } from "../../composables/pluginRefusal";

/**
 * The plugins of the journal: the list page with its items in columns, each plugin with its release, projects and last
 * check. Someone who does not own the journal reads who does.
 */

// ----------[ Types ]----------

type PluginResults = ListResultsData & { items: PluginListItemData[] };

// ----------[ Setup ]----------

defineProps<{
    results: PluginResults;
    frame: ListFrameData;
    filters: ListFiltersData;
    isOwner: boolean;
    ownerName: string | null;
    included: PluginOfferData[];
    stageHref: string;
    addHref: string;
}>();

defineOptions({
    inheritAttrs: false,
});

// ----------[ Composables ]----------

const refusal = usePluginRefusal();
</script>

<template>
    <ListPageLayout :results="results" :frame="frame" :filters="filters" :selected-key="null" data-plugins-page>
        <template v-if="isOwner" #header-actions>
            <PrimaryButton :href="addHref">
                <Icon name="plus" :size="14" />
                {{ translate("plugins.frontend.index.add") }}
            </PrimaryButton>
        </template>
        <template #items>
            <PluginRefusal :refusal="refusal" />
            <PluginItems :items="results.items" :sections="results.sections" />
        </template>
        <template #empty>
            <PluginRefusal :refusal="refusal" />
            <template v-if="isOwner">
                <PluginsEmpty :add-href="addHref">
                    <template v-if="included.length > 0">
                        <PluginOffers
                            class="mt-6 w-full max-w-130 rounded-card border border-border-2 px-3.5 py-1"
                            :offers="included"
                            :stage-href="stageHref"
                        />
                    </template>
                </PluginsEmpty>
            </template>
            <template v-else>
                <PluginsClosed :owner-name="ownerName" />
            </template>
        </template>
    </ListPageLayout>
</template>
