<script setup lang="ts">
import { computed } from "vue";
import IconButton from "@components/button/IconButton.vue";
import Icon from "@components/icon/Icon.vue";
import Menu from "@components/menu/Menu.vue";
import MenuItem from "@components/menu/MenuItem.vue";
import RecordHeader from "@components/reader/RecordHeader.vue";
import type { ProjectDashboardData } from "@generated/types/plugins";
import { translate } from "@shared/translate";
import DashboardRefresh from "../dashboard/DashboardRefresh.vue";

/**
 * The header of a dashboard beside a chat: the plugin with the way to the other dashboards, the project, Refresh and the
 * dashboard over the whole width.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    dashboard: ProjectDashboardData;
}>();

// ----------[ Computed ]----------

const isBusy = computed(() => props.dashboard.busySince !== null);
</script>

<template>
    <RecordHeader :title="dashboard.pluginName" title-on-page="none">
        <template #menu>
            <template v-if="dashboard.tabs.length > 1">
                <Menu :label="translate('plugins.frontend.dashboard.others')" align="left">
                    <template #trigger><Icon name="chevron-down" :size="12" /></template>
                    <template v-for="tab in dashboard.tabs" :key="tab.href">
                        <MenuItem :href="tab.href" :checked="tab.isOpen" radio>{{ tab.label }}</MenuItem>
                    </template>
                </Menu>
            </template>
            <span class="min-w-0 truncate text-body text-text-3" data-dashboard-project>
                {{ dashboard.projectName }}
            </span>
        </template>
        <template v-if="dashboard.refreshHref && dashboard.title">
            <DashboardRefresh :href="dashboard.refreshHref" :is-busy="isBusy" is-icon />
        </template>
        <IconButton
            icon="wide"
            size="lg"
            :label="translate('plugins.frontend.dashboard.full_screen')"
            :href="dashboard.wideHref"
            data-dashboard-wide
        />
    </RecordHeader>
</template>
