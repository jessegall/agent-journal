<script setup lang="ts">
import { computed } from "vue";
import { Link } from "@inertiajs/vue3";
import Icon from "@components/icon/Icon.vue";
import PageTabs from "@components/tabs/PageTabs.vue";
import type { ProjectDashboardPage } from "@generated/types/plugins";
import { translate } from "@shared/translate";
import DashboardBlocks from "../../components/dashboard/DashboardBlocks.vue";
import DashboardMadeAt from "../../components/dashboard/DashboardMadeAt.vue";
import DashboardNone from "../../components/dashboard/DashboardNone.vue";
import DashboardNotice from "../../components/dashboard/DashboardNotice.vue";
import DashboardRefresh from "../../components/dashboard/DashboardRefresh.vue";
import DashboardTitle from "../../components/dashboard/DashboardTitle.vue";
import PluginBar from "../../components/PluginBar.vue";
import PluginPage from "../../components/PluginPage.vue";
import { provideDashboardLink } from "../../composables/dashboardLinks";

/**
 * The dashboard of a plugin for a project: its open page from blocks, with the project and its other dashboards as tabs.
 */

// ----------[ Setup ]----------

const props = defineProps<ProjectDashboardPage>();

const TABS_LABEL = translate("plugins.frontend.dashboard.pages");

// ----------[ Computed ]----------

const isBusy = computed(() => props.dashboard.busySince !== null);
const isOld = computed(() => props.dashboard.newerCheckAt !== null);

const titleButton = computed(() => {
    const first = props.dashboard.blocks[0];

    return first?.type === "button" ? first : null;
});

const shownBlocks = computed(() => props.dashboard.blocks.slice(titleButton.value === null ? 0 : 1));
const hasNotice = computed(() => !isBusy.value && (props.dashboard.failure !== null || isOld.value));

// ----------[ Lifecycle ]----------

provideDashboardLink({ project: props.dashboard.projectId, plugin: props.dashboard.pluginId });
</script>

<template>
    <PluginPage>
        <template #bar>
            <PluginBar :steps="breadcrumbs" :title="title" named>
                <template #beside>
                    <span aria-hidden="true" class="h-4 w-px flex-none bg-line max-sm:hidden" />
                    <PageTabs class="max-sm:hidden" :tabs="dashboard.tabs" :label="TABS_LABEL" />
                </template>
                <template v-if="dashboard.madeAt">
                    <DashboardMadeAt class="max-sm:hidden" :at="dashboard.madeAt" :is-old="isOld" />
                </template>
                <template v-if="dashboard.refreshHref && dashboard.title && !hasNotice">
                    <DashboardRefresh :href="dashboard.refreshHref" :is-busy="isBusy" />
                </template>
            </PluginBar>
            <div class="flex h-12 flex-none items-center border-b border-line px-3 sm:hidden">
                <PageTabs :tabs="dashboard.tabs" :label="TABS_LABEL" />
            </div>
        </template>
        <template v-if="!dashboard.title"><DashboardNone :dashboard="dashboard" /></template>
        <template v-else>
            <div class="flex flex-col gap-8 px-4 pt-5 pb-10 sm:px-6" data-dashboard>
                <header class="flex flex-col gap-2">
                    <template v-if="dashboard.parent">
                        <Link
                            :href="dashboard.parent.href"
                            class="-ml-1 flex h-7 items-center gap-1 self-start rounded-control px-1 text-body text-text hover:bg-hover focus-visible:outline-2 focus-visible:outline-focus pointer-coarse:h-10"
                            data-dashboard-back
                        >
                            <Icon name="chevron-back" :size="14" />
                            {{ dashboard.parent.label }}
                        </Link>
                    </template>
                    <DashboardTitle :title="dashboard.title" :button="titleButton" />
                    <template v-if="dashboard.madeAt">
                        <DashboardMadeAt class="sm:hidden" :at="dashboard.madeAt" :is-old="isOld" />
                    </template>
                </header>
                <template v-if="hasNotice"><DashboardNotice :dashboard="dashboard" /></template>
                <DashboardBlocks :blocks="shownBlocks" />
            </div>
        </template>
    </PluginPage>
</template>
