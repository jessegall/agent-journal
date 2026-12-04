<script setup lang="ts">
import { Head, usePage } from "@inertiajs/vue3";
import { computed } from "vue";
import GuidedChatDialog from "@components/creation/GuidedChatDialog.vue";
import CommandPalette from "@components/shell/CommandPalette.vue";
import KeyboardHelp from "@components/shell/KeyboardHelp.vue";
import AppSidebar from "@components/shell/AppSidebar.vue";
import AppTopbar from "@components/shell/AppTopbar.vue";
import FocusModeBar from "@components/shell/FocusModeBar.vue";
import ProblemConsole from "@components/problems/ProblemConsole.vue";
import InstallationUpdateBar from "@components/shell/InstallationUpdateBar.vue";
import ReconnectingBand from "@components/shell/ReconnectingBand.vue";
import ContextMenu from "@components/menu/ContextMenu.vue";
import ToastRegion from "@components/shell/ToastRegion.vue";
import SidePanelStack from "@components/shell/SidePanelStack.vue";
import { useLiveConnection } from "@/composables/useLiveConnection";
import { useDocumentTitle } from "@/framework/documentTitle";
import { usePresenceHeartbeat } from "@/composables/usePresenceHeartbeat";
import { isRevealed } from "@/composables/protectedView";
import { useShellOverlays, useShellShortcuts } from "@/composables/useShellOverlays";
import type { ListPageLayoutData, ProblemSummaryData, ShellData, ViewerData } from "@/types/generated";

/**
 * The persistent shell every signed-in page sits in.
 */
const page = usePage<{
    viewer: ViewerData;
    layout?: ListPageLayoutData;
    shell?: ShellData;
    title?: string;
    problemSummary?: ProblemSummaryData;
}>();
const { isProblemsOpen } = useShellOverlays();
// problems is the admitted owner's alone: the summary must name the viewer and still be revealed in this tab.
const canOpenProblems = computed(
    () =>
        page.props.viewer.type === "owner" &&
        page.props.problemSummary?.ownerId === page.props.viewer.id &&
        isRevealed("problemSummary"),
);

useLiveConnection();
usePresenceHeartbeat();
useShellShortcuts(() => canOpenProblems.value);
// The page's own title, such as Documents; a page that names none shows its component.
const tabTitle = computed(() => page.props.title ?? page.props.layout?.title ?? null);
const title = computed(() => tabTitle.value ?? page.component);
const documentTitle = useDocumentTitle(() => tabTitle.value);
</script>

<template>
    <template v-if="tabTitle !== null">
        <Head :title="documentTitle" />
    </template>
    <div class="flex h-dvh w-full flex-col overflow-hidden bg-bg text-text">
        <InstallationUpdateBar />
        <ReconnectingBand />
        <div class="flex min-h-0 flex-1">
            <AppSidebar />
            <div class="relative flex min-w-0 flex-1 flex-col">
                <template v-if="page.props.shell">
                    <FocusModeBar><AppTopbar :title="title" :shell="page.props.shell" /></FocusModeBar>
                </template>
                <main class="min-h-0 flex-1 overflow-hidden"><slot /></main>
                <SidePanelStack />
                <template v-if="canOpenProblems">
                    <ProblemConsole />
                </template>
            </div>
        </div>
        <ToastRegion />
        <GuidedChatDialog />
        <CommandPalette :can-open-problems="canOpenProblems" @show-problems="isProblemsOpen = true" />
        <KeyboardHelp :can-open-problems="canOpenProblems" />
        <ContextMenu />
        <div id="overlay-layer" class="contents"></div>
    </div>
</template>
