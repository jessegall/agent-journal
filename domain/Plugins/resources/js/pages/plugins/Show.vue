<script setup lang="ts">
import { computed } from "vue";
import SecondaryButton from "@components/button/SecondaryButton.vue";
import type { PluginShowPage } from "@generated/types/plugins";
import { dayName } from "@shared/format";
import { translate } from "@shared/translate";
import { useNow } from "@shared/useNow";
import PluginBand from "../../components/PluginBand.vue";
import PluginBar from "../../components/PluginBar.vue";
import PluginChecks from "../../components/PluginChecks.vue";
import PluginColumns from "../../components/PluginColumns.vue";
import PluginDetails from "../../components/PluginDetails.vue";
import PluginPage from "../../components/PluginPage.vue";
import PluginProjects from "../../components/PluginProjects.vue";
import PluginReleases from "../../components/PluginReleases.vue";
import PluginRights from "../../components/PluginRights.vue";
import PluginSkills from "../../components/PluginSkills.vue";
import PluginTools from "../../components/PluginTools.vue";
import PluginTop from "../../components/PluginTop.vue";

/**
 * One plugin: the projects it is on for, its releases, and what the release that counts now brings.
 */

// ----------[ Setup ]----------

const props = defineProps<PluginShowPage>();

// ----------[ Composables ]----------

const now = useNow();

// ----------[ Computed ]----------

const hasUpdate = computed(() => props.plugin.projects.some(({ updateHref }) => updateHref !== null));

const meta = computed(() => [
    props.plugin.version,
    props.plugin.source,
    translate("plugins.frontend.show.added", { day: dayName(props.plugin.addedAt, now.value) }),
]);
</script>

<template>
    <PluginPage>
        <template #bar>
            <PluginBar :steps="breadcrumbs" :title="title" :at="plugin.canTurnOn ? 'project' : undefined" />
        </template>
        <PluginTop :title="plugin.name" :meta="meta" />
        <div class="flex flex-col gap-2 px-4 pb-4.5 empty:hidden @min-[700px]:px-6">
            <template v-if="plugin.waiting">
                <PluginBand
                    icon="layers"
                    :title="translate('plugins.frontend.show.new_release', { version: plugin.waiting.name })"
                    :detail="plugin.waiting.line"
                >
                    <SecondaryButton :href="plugin.waiting.href">
                        {{
                            translate(
                                hasUpdate ? "plugins.frontend.show.review_update" : "plugins.frontend.show.review",
                            )
                        }}
                    </SecondaryButton>
                </PluginBand>
            </template>
            <template v-if="plugin.canTurnOn">
                <PluginBand icon="folder" :title="translate('plugins.frontend.show.turn_on')" />
            </template>
        </div>
        <PluginColumns has-line>
            <template #main>
                <PluginProjects :projects="plugin.projects" />
                <PluginReleases :releases="plugin.releases" :add-href="addHref" />
            </template>
            <template #side>
                <PluginRights :rights="plugin.contents.rights" />
                <PluginChecks :checks="plugin.contents.checks" />
                <PluginSkills :skills="plugin.contents.skills" />
                <PluginTools :tools="plugin.contents.tools" />
                <PluginDetails :details="plugin.contents.details" />
            </template>
        </PluginColumns>
    </PluginPage>
</template>
