<script setup lang="ts">
import { ref } from "vue";
import GhostButton from "@components/button/GhostButton.vue";
import PrimaryButton from "@components/button/PrimaryButton.vue";
import SecondaryButton from "@components/button/SecondaryButton.vue";
import SectionLine from "@components/list/SectionLine.vue";
import type { ProjectPluginReleaseData } from "@generated/types/plugins";
import { translate } from "@shared/translate";
import PluginBand from "./PluginBand.vue";
import PluginSection from "./PluginSection.vue";
import { usePluginSend } from "../composables/pluginSend";

/**
 * The release a project has of a plugin, a newer one to update to, and the one before it. Restore asks again in the same
 * place, since the settings go back with it.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    release: ProjectPluginReleaseData;
    isOn: boolean;
}>();

// ----------[ State ]----------

const isAsked = ref(false);

// ----------[ Composables ]----------

const send = usePluginSend();

// ----------[ Methods ]----------

function restore(): void {
    isAsked.value = false;

    const previous = props.release.previous;

    if (previous) send(previous.href);
}
</script>

<template>
    <PluginSection :title="translate('plugins.frontend.plugin_project_release.title')">
        <ul>
            <SectionLine
                icon="layers"
                :name="release.version"
                :line="isOn ? translate('plugins.frontend.plugin_project_release.in_use') : undefined"
            />
            <template v-if="release.update">
                <SectionLine icon="layers" :name="release.update.name" :line="release.update.line">
                    <SecondaryButton size="touch" :href="release.update.href" data-plugin-update-link>
                        {{ translate("plugins.frontend.plugin_project_release.update") }}
                    </SecondaryButton>
                </SectionLine>
            </template>
            <template v-if="release.previous && isAsked">
                <li class="border-t border-line py-1.5">
                    <PluginBand
                        icon="alert"
                        tone="warn"
                        :title="
                            translate('plugins.frontend.plugin_project_release.ask', {
                                version: release.previous.name,
                            })
                        "
                        :detail="translate('plugins.frontend.plugin_project_release.settings_too')"
                    >
                        <GhostButton size="small" @click="isAsked = false">
                            {{ translate("plugins.frontend.plugin_project_release.cancel") }}
                        </GhostButton>
                        <PrimaryButton size="small" data-plugin-restore-confirm @click="restore">
                            {{ translate("plugins.frontend.plugin_project_release.restore") }}
                        </PrimaryButton>
                    </PluginBand>
                </li>
            </template>
            <template v-else-if="release.previous">
                <SectionLine icon="layers" :name="release.previous.name" :line="release.previous.line">
                    <SecondaryButton size="touch" data-plugin-restore @click="isAsked = true">
                        {{ translate("plugins.frontend.plugin_project_release.restore") }}
                    </SecondaryButton>
                </SectionLine>
            </template>
        </ul>
    </PluginSection>
</template>
