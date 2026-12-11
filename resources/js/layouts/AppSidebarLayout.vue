<script setup lang="ts">
import { Head, usePage } from "@inertiajs/vue3";
import { computed } from "vue";
import KeyboardHelp from "@components/shell/KeyboardHelp.vue";
import AppSidebar from "@components/shell/AppSidebar.vue";
import AppTopbar from "@components/shell/AppTopbar.vue";
import FocusModeBar from "@components/shell/FocusModeBar.vue";
import SearchPalette from "@components/shell/SearchPalette.vue";
import SidePanelStack from "@components/shell/SidePanelStack.vue";
import ToastRegion from "@components/shell/ToastRegion.vue";
import { isProtectedViewOpen, useRecoveryGate } from "@/composables/protectedView";
import { useDocumentTitle } from "@/framework/documentTitle";
import { useShellOverlays, useShellShortcuts } from "@/composables/useShellOverlays";
import type { ListFrameData, ShellData, ViewerData } from "@/generated/types/all";

/**
 * The persistent shell every signed-in page sits in.
 */
const page = usePage<{
    viewer: ViewerData;
    frame?: ListFrameData;
    layout?: { title?: string };
    shell?: ShellData;
    title?: string;
}>();
const { isProblemsOpen, canOpenProblems } = useShellOverlays();

useRecoveryGate();
useShellShortcuts();
// The page's own title, such as Documents, from its list frame or its layout; a page that names none shows its component.
const tabTitle = computed(() => page.props.title ?? page.props.frame?.title ?? page.props.layout?.title ?? null);
const title = computed(() => tabTitle.value ?? page.component);
const documentTitle = useDocumentTitle(() => tabTitle.value);
</script>

<template>
    <template v-if="tabTitle !== null">
        <Head :title="documentTitle" />
    </template>
    <div class="flex h-dvh w-full flex-col overflow-hidden bg-bg text-text">
        <div class="flex min-h-0 flex-1">
            <AppSidebar :shell="page.props.shell" />
            <div class="relative flex min-w-0 flex-1 flex-col">
                <template v-if="page.props.shell">
                    <FocusModeBar><AppTopbar :title="title" :shell="page.props.shell" /></FocusModeBar>
                </template>
                <main v-show="isProtectedViewOpen" class="min-h-0 flex-1 overflow-hidden"><slot /></main>
                <SidePanelStack />
            </div>
        </div>
        <template v-if="page.props.shell">
            <SearchPalette :shell="page.props.shell" />
        </template>
        <KeyboardHelp :can-open-problems="canOpenProblems" />
        <div id="overlay-layer" class="contents"></div>
        <ToastRegion />
    </div>
</template>
