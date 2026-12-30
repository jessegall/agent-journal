<script setup lang="ts">
import { computed } from "vue";
import PageActionButton from "@components/button/PageActionButton.vue";
import SecondaryButton from "@components/button/SecondaryButton.vue";
import ItemMenuButton from "@components/list/ItemMenuButton.vue";
import TwoColumns from "@components/layout/TwoColumns.vue";
import type { PluginShowPage } from "@generated/types/plugins";
import { dateTime, dayName } from "@shared/format";
import { translate } from "@shared/translate";
import { useNow } from "@shared/useNow";
import PluginBand from "../../components/PluginBand.vue";
import PluginBar from "../../components/PluginBar.vue";
import PluginChecks from "../../components/PluginChecks.vue";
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

const hasUpdate = computed(
    () =>
        props.plugin.updateCheck?.isReady ||
        (props.plugin.waiting !== null && props.plugin.waiting.name !== props.plugin.version) ||
        props.plugin.projects.some(({ updateHref }) => updateHref !== null),
);

const meta = computed(() => [
    props.plugin.version,
    props.plugin.source,
    translate("plugins.frontend.show.added", { day: dayName(props.plugin.addedAt, now.value) }),
]);
</script>

<template>
    <PluginPage>
        <template #bar>
            <PluginBar :steps="breadcrumbs" :title="title" :at="plugin.canTurnOn ? 'project' : undefined" named>
                <template v-if="plugin.contextMenu" #beside>
                    <ItemMenuButton :mark="plugin.contextMenu.mark" :subject="title" />
                </template>
            </PluginBar>
        </template>
        <PluginTop :title="plugin.name" :meta="meta">
            <template v-if="plugin.updateCheck">
                <div class="flex w-full flex-col items-start gap-1 @min-[700px]:w-auto @min-[700px]:items-end">
                    <PageActionButton :action="plugin.updateCheck.action" />
                    <template v-if="plugin.updateCheck.label">
                        <p class="m-0 text-small text-text-3" role="status">
                            {{ plugin.updateCheck.label }}
                            <template v-if="plugin.updateCheck.checkedAt">
                                · {{ dateTime(plugin.updateCheck.checkedAt) }}
                            </template>
                        </p>
                    </template>
                </div>
            </template>
        </PluginTop>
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
        <TwoColumns has-line>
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
        </TwoColumns>
    </PluginPage>
</template>
