<script setup lang="ts">
import { Link } from "@inertiajs/vue3";
import Icon from "@components/icon/Icon.vue";
import type { PluginWayData } from "@generated/types/plugins";
import { translate } from "@shared/translate";
import PluginSection from "./PluginSection.vue";

/**
 * The ways to add a plugin, each a page of its own, with the open one marked.
 */

// ----------[ Setup ]----------

defineProps<{
    ways: readonly PluginWayData[];
}>();
</script>

<template>
    <PluginSection :title="translate('plugins.frontend.plugin_add_frame.source')">
        <nav
            class="mt-2 grid grid-cols-2 gap-2 @min-[560px]:grid-cols-4"
            :aria-label="translate('plugins.frontend.plugin_add_frame.source')"
        >
            <template v-for="way in ways" :key="way.href">
                <Link
                    :href="way.href"
                    class="flex min-h-12 items-center gap-2 rounded-card border p-3 text-field font-medium hover:bg-hover focus-visible:outline-2 focus-visible:outline-offset-1 focus-visible:outline-focus @min-[560px]:flex-col @min-[560px]:items-start"
                    :class="way.isChosen ? 'border-text-3 bg-sel text-text' : 'border-border-2 text-text-2'"
                    :aria-current="way.isChosen ? 'page' : undefined"
                >
                    <Icon :name="way.icon" :size="16" :class="way.isChosen ? 'text-text' : 'text-text-3'" />
                    {{ way.label }}
                </Link>
            </template>
        </nav>
    </PluginSection>
</template>
