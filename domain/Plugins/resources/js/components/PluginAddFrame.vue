<script setup lang="ts">
import GhostButton from "@components/button/GhostButton.vue";
import TwoColumns from "@components/layout/TwoColumns.vue";
import type { BreadcrumbData } from "@generated/types/core";
import type { PluginLineData, PluginRefusalData, PluginWayData } from "@generated/types/plugins";
import { translate } from "@shared/translate";
import PluginBar from "./PluginBar.vue";
import PluginPage from "./PluginPage.vue";
import PluginRefusal from "./PluginRefusal.vue";
import PluginToReview from "./PluginToReview.vue";
import PluginWays from "./PluginWays.vue";

/**
 * The first step of adding a plugin: the ways to do it with the chosen one's own part under them, why the last source
 * was refused, and beside them the releases that wait for their review.
 */

// ----------[ Setup ]----------

defineProps<{
    title: string;
    breadcrumbs: BreadcrumbData[];
    ways: readonly PluginWayData[];
    toReview: readonly PluginLineData[];
    refusal: PluginRefusalData | null;
}>();
</script>

<template>
    <PluginPage>
        <template #bar>
            <PluginBar :steps="breadcrumbs" :title="title" at="source">
                <GhostButton :href="breadcrumbs[0]?.href">
                    {{ translate("core.frontend.words.cancel") }}
                </GhostButton>
            </PluginBar>
        </template>
        <PluginRefusal :refusal="refusal"><slot name="refused" /></PluginRefusal>
        <TwoColumns :has-line="refusal !== null">
            <template #main>
                <PluginWays :ways="ways" />
                <slot />
            </template>
            <template #side>
                <PluginToReview :releases="toReview" />
            </template>
        </TwoColumns>
    </PluginPage>
</template>
