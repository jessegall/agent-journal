<script setup lang="ts">
import { Head, usePage } from "@inertiajs/vue3";
import { computed, useTemplateRef, watch } from "vue";
import HealthBar from "@components/health/HealthBar.vue";
import KeyboardHelp from "@components/shell/KeyboardHelp.vue";
import AppSidebar from "@components/shell/AppSidebar.vue";
import PageActionHost from "@components/dialog/PageActionHost.vue";
import ContextMenu from "@components/menu/ContextMenu.vue";
import FrameSections from "@components/shell/FrameSections.vue";
import AppTopbar from "@components/shell/AppTopbar.vue";
import AppUpdateBar from "@components/shell/AppUpdateBar.vue";
import SearchPalette from "@components/shell/SearchPalette.vue";
import ToastRegion from "@components/shell/ToastRegion.vue";
import { useDocumentTitle } from "@/framework/documentTitle";
import { useShellShortcuts } from "@/composables/useShellOverlays";
import { keepPageBefore } from "@shared/pageBefore";
import { useAppearance } from "@shared/useAppearance";
import { provideMenuHost } from "@shared/useContextMenu";
import { translate } from "@shared/translate";
import type { BreadcrumbData, ListFrameData } from "@/generated/types/all";

/**
 * The persistent shell every signed-in page sits in.
 */

// ----------[ Setup ]----------

const NOT_FOUND = "errors/NotFound";

// ----------[ Composables ]----------

const page = usePage<{
    frame?: ListFrameData;
    layout?: { title?: string };
    title?: string;
    hasTopBar?: boolean;
    isFullScreen?: boolean;
    breadcrumbs?: BreadcrumbData[];
}>();

const content = useTemplateRef<HTMLElement>("content");
const documentTitle = useDocumentTitle(() => tabTitle.value);

// ----------[ Computed ]----------

const tabTitle = computed(() => page.props.title ?? page.props.frame?.title ?? page.props.layout?.title ?? null);
const title = computed(() => tabTitle.value ?? page.component);

// ----------[ Watchers ]----------

watch(() => [page.url, title.value], keepWayBack, { immediate: true });

// ----------[ Lifecycle ]----------

useAppearance();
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
        <button
            type="button"
            class="sr-only focus:not-sr-only focus:fixed focus:top-2 focus:left-2 focus:z-(--z-menu) focus:rounded-control focus:border focus:border-border-2 focus:bg-raised focus:px-3 focus:py-1.5 focus:text-body focus:outline-2 focus:outline-focus"
            data-skip-to-page
            @click="content?.focus()"
        >
            {{ translate("core.frontend.shell.skip_to_page") }}
        </button>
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
        </PageActionHost>
        <SearchPalette :shell="page.props.shell" />
        <KeyboardHelp />
        <div id="overlay-layer" class="contents"></div>
        <ToastRegion />
    </div>
</template>
