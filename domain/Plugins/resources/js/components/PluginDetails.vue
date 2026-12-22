<script setup lang="ts">
import FoldedSection from "@components/display/FoldedSection.vue";
import type { PluginFactData } from "@generated/types/plugins";
import { translate } from "@shared/translate";
import PluginFacts from "./PluginFacts.vue";

/**
 * The exact details of a release or a check, such as its digest, shut until someone asks for them.
 */

// ----------[ Setup ]----------

defineProps<{
    details: readonly PluginFactData[];
}>();
</script>

<template>
    <FoldedSection :title="translate('plugins.frontend.plugin_details.title')">
        <PluginFacts :facts="details" code class="px-6 pb-4" />
    </FoldedSection>
</template>
