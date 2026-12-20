import { createInertiaApp } from "@inertiajs/vue3";
import type { DefineComponent } from "vue";
import { echoLive } from "@inertiajs/core/echo";
import { journalEcho } from "@shared/echo";
import { resolvePage } from "@/framework/pages";
import { ignoreMissingReloads } from "@/framework/missingPages";
import { markLiveReloadsAutomatic } from "@shared/automaticRequests";
import { watchRequestBursts } from "@/framework/requestBursts";
import { watchBrowserErrors } from "@/framework/browserErrors";
import { pressedControlRegistry } from "@/framework/pressedControls";
import { maintenanceWait } from "@/framework/maintenanceWait";
import { versionReloader } from "@/framework/versionReloader";
import AppSidebarLayout from "@layouts/AppSidebarLayout.vue";

// Signing in and the first-run setup come before anyone has signed in: they draw no frame.
const PAGE_PREFIXES_WITHOUT_FRAME = ["login/", "setups/"];

const browserErrors = watchBrowserErrors(window, import.meta.url, import.meta.env.DEV);

import.meta.hot?.dispose(browserErrors.stop);

if (import.meta.env.DEV) watchRequestBursts();

ignoreMissingReloads();
markLiveReloadsAutomatic();
pressedControlRegistry.watch();
maintenanceWait.watch();
versionReloader.watch();

function layoutOf(name: string): DefineComponent | null {
    if (PAGE_PREFIXES_WITHOUT_FRAME.some((prefix) => name.startsWith(prefix))) return null;

    return AppSidebarLayout as DefineComponent;
}

void createInertiaApp({
    resolve: resolvePage,
    // Each page's head title is whole already: its own title and the journal's name (framework/documentTitle).
    title: (title) => title,
    layout: layoutOf,
    withApp: (app) => browserErrors.attachVueErrors(app),
    // The thin progress bar shows at once on every navigation, so a pressed link answers within a frame.
    progress: {
        color: "#5e64c9",
        delay: 0,
    },
    // Live props listen through Inertia's own Echo transport, on the tab's one connection.
    live: echoLive({ echo: journalEcho, echoIsConfigured: () => true }),
});
