<script setup lang="ts">
import { Link } from "@inertiajs/vue3";
import GhostButton from "@components/button/GhostButton.vue";
import SecondaryButton from "@components/button/SecondaryButton.vue";
import Icon from "@components/icon/Icon.vue";
import type { BreadcrumbData } from "@generated/types/core";
import type { PluginLineData, PluginRefusalData, PluginWayData } from "@generated/types/plugins";
import { translate } from "@shared/translate";
import PluginBar from "./PluginBar.vue";
import PluginColumns from "./PluginColumns.vue";
import PluginLine from "./PluginLine.vue";
import PluginPage from "./PluginPage.vue";
import PluginRefusal from "./PluginRefusal.vue";
import PluginSection from "./PluginSection.vue";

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
                    {{ translate("plugins.frontend.plugin_add_frame.cancel") }}
                </GhostButton>
            </PluginBar>
        </template>
        <PluginRefusal :refusal="refusal"><slot name="refused" /></PluginRefusal>
        <PluginColumns :has-line="refusal !== null">
            <template #main>
                <PluginSection :title="translate('plugins.frontend.plugin_add_frame.source')">
                    <nav
                        class="mt-2 grid grid-cols-2 gap-2 @min-[560px]:grid-cols-4"
                        :aria-label="translate('plugins.frontend.plugin_add_frame.source')"
                    >
                        <Link
                            v-for="way in ways"
                            :key="way.href"
                            :href="way.href"
                            class="flex min-h-12 items-center gap-2 rounded-card border p-3 text-field font-medium hover:bg-hover focus-visible:outline-2 focus-visible:outline-offset-1 focus-visible:outline-focus @min-[560px]:flex-col @min-[560px]:items-start"
                            :class="way.isChosen ? 'border-text-3 bg-sel text-text' : 'border-border-2 text-text-2'"
                            :aria-current="way.isChosen ? 'page' : undefined"
                        >
                            <Icon :name="way.icon" :size="16" :class="way.isChosen ? 'text-text' : 'text-text-3'" />
                            {{ way.label }}
                        </Link>
                    </nav>
                </PluginSection>
                <slot />
            </template>
            <template #side>
                <PluginSection
                    :title="translate('plugins.frontend.plugin_add_frame.to_review')"
                    :count="toReview.length"
                >
                    <ul>
                        <template v-for="release in toReview" :key="release.href">
                            <PluginLine icon="plug" :name="release.name" :line="release.line">
                                <SecondaryButton size="touch" :href="release.href">
                                    {{ translate("plugins.frontend.plugin_add_frame.review") }}
                                </SecondaryButton>
                            </PluginLine>
                        </template>
                    </ul>
                    <template v-if="toReview.length === 0">
                        <p class="m-0 text-small text-text-3">
                            {{ translate("plugins.frontend.plugin_add_frame.none") }}
                        </p>
                    </template>
                </PluginSection>
            </template>
        </PluginColumns>
    </PluginPage>
</template>
