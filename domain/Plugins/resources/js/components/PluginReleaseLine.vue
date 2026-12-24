<script setup lang="ts">
import { ref } from "vue";
import DangerButton from "@components/button/DangerButton.vue";
import GhostButton from "@components/button/GhostButton.vue";
import SecondaryButton from "@components/button/SecondaryButton.vue";
import StateBadge from "@components/feedback/StateBadge.vue";
import SectionLine from "@components/list/SectionLine.vue";
import type { PluginReleaseLineData } from "@generated/types/plugins";
import { dayName } from "@shared/format";
import { translate } from "@shared/translate";
import { useNow } from "@shared/useNow";
import PluginBand from "./PluginBand.vue";
import { usePluginSend } from "../composables/pluginSend";

/**
 * One release of a plugin with what the owner can do with it. Revoke asks again in the same place, since it turns the
 * release off everywhere for good.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    release: PluginReleaseLineData;
}>();

// ----------[ State ]----------

const isAsked = ref(false);

// ----------[ Composables ]----------

const now = useNow();
const send = usePluginSend();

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

function revoke(): void {
    isAsked.value = false;

    if (props.release.revokeHref) send(props.release.revokeHref);
}
</script>

<template>
    <template v-if="isAsked">
        <li class="py-1.5">
            <PluginBand
                icon="alert"
                tone="danger"
                :title="translate('plugins.frontend.plugin_releases.ask', { version: release.version })"
                :detail="costOf(release)"
            >
                <GhostButton size="small" @click="isAsked = false">
                    {{ translate("plugins.frontend.plugin_releases.cancel") }}
                </GhostButton>
                <DangerButton size="small" data-plugin-revoke-confirm @click="revoke">
                    {{ translate("plugins.frontend.plugin_releases.revoke") }}
                </DangerButton>
            </PluginBand>
        </li>
    </template>
    <template v-else>
        <SectionLine icon="layers" :name="release.version" :line="lineOf(release)">
            <template v-if="release.reviewHref">
                <SecondaryButton size="touch" :href="release.reviewHref">
                    {{ translate("plugins.frontend.plugin_releases.review") }}
                </SecondaryButton>
            </template>
            <template v-if="release.status === 'revoked'">
                <StateBadge :label="translate('plugins.frontend.plugin_releases.off')" tone="waiting" />
            </template>
            <template v-if="release.revokeHref">
                <GhostButton size="touch" data-plugin-revoke @click="isAsked = true">
                    {{ translate("plugins.frontend.plugin_releases.revoke") }}
                </GhostButton>
            </template>
        </SectionLine>
    </template>
</template>
