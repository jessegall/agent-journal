<script setup lang="ts">
import { Head, usePage } from "@inertiajs/vue3";
import { computed, useTemplateRef, watch } from "vue";
import SecondaryButton from "@components/button/SecondaryButton.vue";
import HealthBar from "@components/health/HealthBar.vue";
import KeyboardHelp from "@components/shell/KeyboardHelp.vue";
import AppSidebar from "@components/shell/AppSidebar.vue";
import PageActionHost from "@components/dialog/PageActionHost.vue";
import ContextMenu from "@components/menu/ContextMenu.vue";
import FrameSections from "@components/shell/FrameSections.vue";
import AppTopbar from "@components/shell/AppTopbar.vue";
import AppUpdateBar from "@components/shell/AppUpdateBar.vue";
import Spotlight from "@components/shell/Spotlight.vue";
import ToastRegion from "@components/shell/ToastRegion.vue";
import { useDocumentTitle } from "@/framework/documentTitle";
import { useShellShortcuts } from "@/composables/useShellOverlays";
import { keepPageBefore } from "@shared/pageBefore";
import { useAppContext } from "@/framework/appContext";
import { useAppearance } from "@shared/useAppearance";
import { useCodeTheme } from "@shared/codeTheme";
import { provideMenuHost } from "@shared/useContextMenu";
import { translate } from "@shared/translate";
import type { BreadcrumbData, ListFrameData } from "@/generated/types/all";

/**
 * The persistent shell every signed-in page sits in.
 */

// ----------[ Setup ]----------

const NOT_FOUND = "errors/NotFound";

// ----------[ State ]----------

const content = useTemplateRef<HTMLElement>("content");

// ----------[ Composables ]----------

const page = usePage<{
    frame?: ListFrameData;
    layout?: { title?: string };
    title?: string;
    hasTopBar?: boolean;
    isFullScreen?: boolean;
    breadcrumbs?: BreadcrumbData[];
}>();

const { installation } = useAppContext();
const documentTitle = useDocumentTitle(() => tabTitle.value);

// ----------[ Computed ]----------

const tabTitle = computed(() => page.props.title ?? page.props.frame?.title ?? page.props.layout?.title ?? null);
const title = computed(() => tabTitle.value ?? page.component);

// ----------[ Watchers ]----------

watch(() => [page.url, title.value], keepWayBack, { immediate: true });

// ----------[ Lifecycle ]----------

useAppearance();
useCodeTheme(() => installation.value?.codeTheme);
useShellShortcuts();
provideMenuHost();

// ----------[ Methods ]----------

function keepWayBack(): void {
    if (!page.props.isFullScreen && page.component !== NOT_FOUND)
        keepPageBefore({ label: title.value, href: page.url });
}
</script>

<template>
    <template v-if="tabTitle">
        <Head :title="documentTitle" />
    </template>
    <div class="flex h-dvh w-full flex-col overflow-hidden bg-bg text-text">
        <div
            class="sr-only focus-within:not-sr-only focus-within:fixed focus-within:top-2 focus-within:left-2 focus-within:z-(--z-menu)"
        >
            <SecondaryButton data-skip-to-page @click="content?.focus()">
                {{ translate("core.frontend.shell.skip_to_page") }}
            </SecondaryButton>
        </div>
        <PageActionHost>
            <HealthBar />
            <AppUpdateBar />
            <div class="flex min-h-0 flex-1">
                <template v-if="!page.props.isFullScreen">
                    <AppSidebar :shell="page.props.shell" />
                </template>
                <div class="relative flex min-w-0 flex-1 flex-col">
                    <template v-if="page.props.hasTopBar">
                        <AppTopbar :title="title" :breadcrumbs="page.props.breadcrumbs ?? []" />
                    </template>
                    <main
                        ref="content"
                        tabindex="-1"
                        class="outline-none min-h-0 flex-1 overflow-hidden max-[760px]:pb-(--open-chats-height,0px)"
                    >
                        <slot />
                        <ContextMenu />
                        <FrameSections />
                    </main>
                </div>
            </div>
            <Spotlight :shell="page.props.shell" />
        </PageActionHost>
        <KeyboardHelp />
        <div id="overlay-layer" class="contents"></div>
        <ToastRegion />
    </div>
</template>
