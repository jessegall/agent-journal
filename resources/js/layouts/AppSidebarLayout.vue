<script setup lang="ts">
import { Head, usePage } from "@inertiajs/vue3";
import { computed } from "vue";
import KeyboardHelp from "@components/shell/KeyboardHelp.vue";
import AppSidebar from "@components/shell/AppSidebar.vue";
import PageActionHost from "@components/dialog/PageActionHost.vue";
import ContextMenu from "@components/menu/ContextMenu.vue";
import DialogPageBackdrop from "@components/shell/DialogPageBackdrop.vue";
import FrameSections from "@components/shell/FrameSections.vue";
import AppTopbar from "@components/shell/AppTopbar.vue";
import AppUpdateBar from "@components/shell/AppUpdateBar.vue";
import FocusModeBar from "@components/shell/FocusModeBar.vue";
import SearchPalette from "@components/shell/SearchPalette.vue";
import ToastRegion from "@components/shell/ToastRegion.vue";
import { isProtectedViewOpen, useRecoveryGate } from "@/composables/protectedView";
import { useDocumentTitle } from "@/framework/documentTitle";
import { useShellShortcuts } from "@/composables/useShellOverlays";
import { provideMenuHost } from "@shared/useContextMenu";
import type { ListFrameData, ShellData, ViewerData } from "@/generated/types/all";

/**
 * The persistent shell every signed-in page sits in.
 */

// ----------[ Composables ]----------

const page = usePage<{
    viewer: ViewerData;
    frame?: ListFrameData;
    layout?: { title?: string };
    dialog?: { title?: string };
    shell?: ShellData;
    title?: string;
    hasTopBar?: boolean;
}>();

const documentTitle = useDocumentTitle(() => tabTitle.value);

// ----------[ Computed ]----------

const tabTitle = computed(
    () => page.props.title ?? page.props.frame?.title ?? page.props.layout?.title ?? page.props.dialog?.title ?? null,
);

const title = computed(() => tabTitle.value ?? page.component);

// ----------[ Lifecycle ]----------

useRecoveryGate();
useShellShortcuts();
provideMenuHost();
</script>

<template>
    <template v-if="tabTitle">
        <Head :title="documentTitle" />
    </template>
    <div class="flex h-dvh w-full flex-col overflow-hidden bg-bg text-text">
        <AppUpdateBar />
        <div class="flex min-h-0 flex-1">
            <AppSidebar :shell="page.props.shell" />
            <div class="relative flex min-w-0 flex-1 flex-col">
                <template v-if="page.props.shell">
                    <FocusModeBar :hidden="page.props.hasTopBar === false">
                        <AppTopbar :title="title" :shell="page.props.shell" />
                    </FocusModeBar>
                </template>
                <main v-show="isProtectedViewOpen" class="min-h-0 flex-1 overflow-hidden">
                    <PageActionHost>
                        <DialogPageBackdrop />
                        <slot />
                        <ContextMenu />
                        <FrameSections />
                    </PageActionHost>
                </main>
            </div>
        </div>
        <template v-if="page.props.shell">
            <SearchPalette :shell="page.props.shell" />
        </template>
        <KeyboardHelp />
        <div id="overlay-layer" class="contents"></div>
        <ToastRegion />
    </div>
</template>
