<script setup lang="ts">
import PageActionButton from "@components/button/PageActionButton.vue";
import SecondaryButton from "@components/button/SecondaryButton.vue";
import StateBadge from "@components/feedback/StateBadge.vue";
import SectionLine from "@components/list/SectionLine.vue";
import type { PluginReleaseLineData } from "@generated/types/plugins";
import { dayName } from "@shared/format";
import { translate } from "@shared/translate";
import { useNow } from "@shared/useNow";

/**
 * One release of a plugin with what the owner can do with it.
 */

// ----------[ Setup ]----------

defineProps<{
    release: PluginReleaseLineData;
}>();

// ----------[ Composables ]----------

const now = useNow();

// ----------[ Methods ]----------

function lineOf(release: PluginReleaseLineData): string {
    const day = dayName(release.since, now.value);

    if (release.projects > 0) {
        return translate("plugins.frontend.plugin_releases.in_use", { count: release.projects });
    }

    if (release.status === "staged") return translate("plugins.frontend.plugin_releases.not_approved");

    return release.status === "approved"
        ? translate("plugins.frontend.plugin_releases.approved", { day })
        : translate("plugins.frontend.plugin_releases.revoked", { day });
}
</script>

<template>
    <SectionLine icon="layers" :name="release.version" :line="lineOf(release)">
        <template v-if="release.reviewHref">
            <SecondaryButton size="touch" :href="release.reviewHref">
                {{ translate("plugins.frontend.plugin_releases.review") }}
            </SecondaryButton>
        </template>
        <template v-if="release.status === 'revoked'">
            <StateBadge :label="translate('plugins.frontend.plugin_releases.off')" tone="waiting" />
        </template>
        <template v-if="release.revoke">
            <PageActionButton :action="release.revoke" size="touch" is-quiet data-plugin-revoke />
        </template>
    </SectionLine>
</template>
