<script setup lang="ts">
import ScrollPane from "@components/layout/ScrollPane.vue";
import type { ProjectDashboardData } from "@generated/types/plugins";
import DashboardContent from "../dashboard/DashboardContent.vue";
import ChatDashboardHeader from "./ChatDashboardHeader.vue";

/**
 * The dashboard of a plugin in one column beside a chat whose agent works in the project. Another page starts at its top.
 */

// ----------[ Setup ]----------

defineProps<{
    dashboard: ProjectDashboardData;
}>();

defineOptions({
    inheritAttrs: false,
});
</script>

<template>
    <div class="flex h-full min-h-0 flex-col" data-chat-dashboard>
        <ChatDashboardHeader :dashboard="dashboard" />
        <ScrollPane :key="dashboard.title ?? ''" class="@container">
            <DashboardContent :dashboard="dashboard" is-in-panel />
        </ScrollPane>
    </div>
</template>
