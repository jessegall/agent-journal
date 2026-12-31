<script setup lang="ts">
import { computed } from "vue";
import ItemMenuButton from "@components/list/ItemMenuButton.vue";
import TwoColumns from "@components/layout/TwoColumns.vue";
import type { PluginShowPage } from "@generated/types/plugins";
import { dayName } from "@shared/format";
import { translate } from "@shared/translate";
import { useNow } from "@shared/useNow";
import PluginBand from "../../components/PluginBand.vue";
import PluginBar from "../../components/PluginBar.vue";
import PluginContents from "../../components/PluginContents.vue";
import PluginPage from "../../components/PluginPage.vue";
import PluginProjects from "../../components/PluginProjects.vue";
import PluginReleases from "../../components/PluginReleases.vue";
import PluginTop from "../../components/PluginTop.vue";
import PluginUpdateCheck from "../../components/PluginUpdateCheck.vue";
import PluginWaitingRelease from "../../components/PluginWaitingRelease.vue";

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
                <PluginUpdateCheck :check="plugin.updateCheck" />
            </template>
        </PluginTop>
        <div class="flex flex-col gap-2 px-4 pb-4.5 empty:hidden @min-[700px]:px-6">
            <template v-if="plugin.waiting">
                <PluginWaitingRelease :waiting="plugin.waiting" :has-update="hasUpdate" />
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
                <PluginContents :contents="plugin.contents" />
            </template>
        </TwoColumns>
    </PluginPage>
</template>
