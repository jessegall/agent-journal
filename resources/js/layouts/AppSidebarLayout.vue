<script setup lang="ts">
import TextLink from "@components/Text/TextLink.vue";
import { Head, usePage } from "@inertiajs/vue3";
import { computed } from "vue";
import GuidedChatDialog from "@components/creation/GuidedChatDialog.vue";
import CommandPalette from "@components/shell/CommandPalette.vue";
import KeyboardHelp from "@components/shell/KeyboardHelp.vue";
import AppSidebar from "@components/shell/AppSidebar.vue";
import AppTopbar from "@components/shell/AppTopbar.vue";
import ProblemConsole from "@components/Problems/ProblemConsole.vue";
import InstallationUpdateBar from "@components/shell/InstallationUpdateBar.vue";
import ToastRegion from "@components/shell/ToastRegion.vue";
import SidePanelStack from "@components/shell/SidePanelStack.vue";
import { liveStage, retryLiveConnection, useLiveConnection } from "@/composables/useLiveConnection";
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
// Problems is the admitted owner's alone: the summary must name the viewer and still be revealed in this tab.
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
        <div class="flex min-h-0 flex-1">
            <AppSidebar />
            <div class="relative flex min-w-0 flex-1 flex-col">
                <template v-if="page.props.shell">
                    <AppTopbar :title="title" :shell="page.props.shell" />
                </template>
                <template v-if="page.props.shell && liveStage === 'refused'">
                    <p
                        role="status"
                        class="flex items-center gap-2 border-b border-border px-4 py-1 text-small text-text-3"
                    >
                        {{ page.props.shell.reconnecting }}
                        <TextLink @click="retryLiveConnection()">{{ page.props.shell.retry }}</TextLink>
                    </p>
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
        <div id="overlay-layer" class="contents"></div>
    </div>
</template>
