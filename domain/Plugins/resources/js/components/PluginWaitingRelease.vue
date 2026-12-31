<script setup lang="ts">
import SecondaryButton from "@components/button/SecondaryButton.vue";
import type { PluginRecordData } from "@generated/types/plugins";
import { translate } from "@shared/translate";
import PluginBand from "./PluginBand.vue";

/**
 * A newer release of a plugin that waits for its review.
 */

// ----------[ Setup ]----------

defineProps<{
    waiting: NonNullable<PluginRecordData["waiting"]>;
    hasUpdate: boolean;
}>();
</script>

<template>
    <PluginBand
        icon="layers"
        :title="translate('plugins.frontend.show.new_release', { version: waiting.name })"
        :detail="waiting.line"
    >
        <SecondaryButton :href="waiting.href">
            {{ translate(hasUpdate ? "plugins.frontend.show.review_update" : "plugins.frontend.show.review") }}
        </SecondaryButton>
    </PluginBand>
</template>
