<script setup lang="ts">
import { ref } from "vue";
import { router } from "@inertiajs/vue3";
import DangerButton from "@components/button/DangerButton.vue";
import GhostButton from "@components/button/GhostButton.vue";
import SecondaryButton from "@components/button/SecondaryButton.vue";
import Icon from "@components/icon/Icon.vue";
import type { PluginReleaseLineData } from "@generated/types/plugins";
import { dayName } from "@shared/format";
import { translate } from "@shared/translate";
import { useNow } from "@shared/useNow";
import PluginBand from "./PluginBand.vue";
import PluginLine from "./PluginLine.vue";
import PluginSection from "./PluginSection.vue";

/**
 * The releases of a plugin with what the owner can do with each. Revoke asks again in the same place, since it turns
 * the release off everywhere for good.
 */

// ----------[ Setup ]----------

defineProps<{
    releases: readonly PluginReleaseLineData[];
    addHref: string;
}>();

// ----------[ State ]----------

const askedId = ref<string | null>(null);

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

function costOf(release: PluginReleaseLineData): string {
    if (release.projects === 0) return translate("plugins.frontend.plugin_releases.for_good");

    return translate("plugins.frontend.plugin_releases.turns_off", { count: release.projects });
}

function revoke(release: PluginReleaseLineData): void {
    askedId.value = null;

    if (release.revokeHref) router.post(release.revokeHref, {}, { preserveScroll: true, preserveState: true });
}
</script>

<template>
    <PluginSection :title="translate('plugins.frontend.plugin_releases.title')" :count="releases.length">
        <template #aside>
            <GhostButton size="small" :href="addHref">
                <Icon name="plus" :size="13" />
                {{ translate("plugins.frontend.plugin_releases.add") }}
            </GhostButton>
        </template>
        <ul>
            <template v-for="release in releases" :key="release.id">
                <template v-if="askedId === release.id">
                    <li class="py-1.5">
                        <PluginBand
                            icon="alert"
                            tone="danger"
                            :title="translate('plugins.frontend.plugin_releases.ask', { version: release.version })"
                            :detail="costOf(release)"
                        >
                            <GhostButton size="small" @click="askedId = null">
                                {{ translate("plugins.frontend.plugin_releases.cancel") }}
                            </GhostButton>
                            <DangerButton size="small" data-plugin-revoke-confirm @click="revoke(release)">
                                {{ translate("plugins.frontend.plugin_releases.revoke") }}
                            </DangerButton>
                        </PluginBand>
                    </li>
                </template>
                <template v-else>
                    <PluginLine icon="layers" :name="release.version" :line="lineOf(release)">
                        <template v-if="release.reviewHref">
                            <SecondaryButton size="touch" :href="release.reviewHref">
                                {{ translate("plugins.frontend.plugin_releases.review") }}
                            </SecondaryButton>
                        </template>
                        <template v-if="release.revokeHref">
                            <GhostButton size="touch" data-plugin-revoke @click="askedId = release.id">
                                {{ translate("plugins.frontend.plugin_releases.revoke") }}
                            </GhostButton>
                        </template>
                    </PluginLine>
                </template>
            </template>
        </ul>
    </PluginSection>
</template>
