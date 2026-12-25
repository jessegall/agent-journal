<script setup lang="ts">
import { computed } from "vue";
import PageTabs from "@components/tabs/PageTabs.vue";
import type { ProjectDashboardPage } from "@generated/types/plugins";
import { translate } from "@shared/translate";
import DashboardContent from "../../components/dashboard/DashboardContent.vue";
import DashboardMadeAt from "../../components/dashboard/DashboardMadeAt.vue";
import DashboardRefresh from "../../components/dashboard/DashboardRefresh.vue";
import PluginBar from "../../components/PluginBar.vue";
import PluginPage from "../../components/PluginPage.vue";

/**
 * The dashboard of a plugin for a project: its open page from blocks, with the project and its other dashboards as tabs.
 */

// ----------[ Setup ]----------

const props = defineProps<ProjectDashboardPage>();

const TABS_LABEL = translate("plugins.frontend.dashboard.pages");

// ----------[ Computed ]----------

const isBusy = computed(() => props.dashboard.busySince !== null);
const isOld = computed(() => props.dashboard.newerCheckAt !== null);
const hasNotice = computed(() => !isBusy.value && (props.dashboard.failure !== null || isOld.value));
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
                <template v-if="dashboard.refreshHref && dashboard.title">
                    <DashboardRefresh class="sm:hidden" :href="dashboard.refreshHref" :is-busy="isBusy" is-icon />
                </template>
                <template v-if="dashboard.refreshHref && dashboard.title && !hasNotice">
                    <DashboardRefresh class="max-sm:hidden" :href="dashboard.refreshHref" :is-busy="isBusy" />
                </template>
            </PluginBar>
            <div class="flex h-12 flex-none items-center border-b border-line px-3 sm:hidden">
                <PageTabs :tabs="dashboard.tabs" :label="TABS_LABEL" />
            </div>
        </template>
        <DashboardContent :dashboard="dashboard" />
    </PluginPage>
</template>
