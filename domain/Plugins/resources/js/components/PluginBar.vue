<script setup lang="ts">
import Breadcrumbs from "@components/navigation/Breadcrumbs.vue";
import PageBar from "@components/layout/PageBar.vue";
import PagesButton from "@components/layout/PagesButton.vue";
import type { BreadcrumbData } from "@generated/types/core";
import { translate } from "@shared/translate";
import PluginSteps, { type PluginStep } from "./PluginSteps.vue";

/**
 * The bar above a page of the plugins: the way back to it, where adding a plugin stands, and its buttons at the end. A
 * named one says on a phone what the page is of instead of what is above it. What belongs beside the title goes in a slot.
 */

// ----------[ Setup ]----------

defineProps<{
    steps: BreadcrumbData[];
    title: string;
    at?: PluginStep;
    named?: boolean;
}>();
</script>

<template>
    <PageBar class="gap-2.5 pr-2 pl-4" :aria-label="translate('plugins.frontend.plugin_bar.label')">
        <template v-if="steps.length === 0"><PagesButton /></template>
        <Breadcrumbs :steps="steps" :title="title">
            <template v-if="named" #default>{{ title }}</template>
        </Breadcrumbs>
        <slot name="beside" />
        <template v-if="at"><PluginSteps :at="at" class="max-sm:hidden" /></template>
        <div class="ml-auto flex flex-none items-center gap-2"><slot /></div>
    </PageBar>
</template>
