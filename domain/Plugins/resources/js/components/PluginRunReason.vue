<script setup lang="ts">
import SecondaryButton from "@components/button/SecondaryButton.vue";
import { translate } from "@shared/translate";
import PluginLine from "./PluginLine.vue";
import PluginSection from "./PluginSection.vue";

/**
 * Why a check failed or fell short, with the way to another checkout where that helps.
 */

// ----------[ Setup ]----------

defineProps<{
    reason: string;
    checkoutHref: string | null;
}>();
</script>

<template>
    <PluginSection :title="translate('plugins.frontend.run.why')">
        <ul>
            <PluginLine icon="alert" :name="reason">
                <template v-if="checkoutHref">
                    <SecondaryButton size="touch" :href="checkoutHref">
                        {{ translate("plugins.frontend.run.change_checkout") }}
                    </SecondaryButton>
                </template>
            </PluginLine>
        </ul>
    </PluginSection>
</template>
