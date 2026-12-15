import { createInertiaApp } from "@inertiajs/vue3";
import type { DefineComponent } from "vue";
import { echoLive } from "@inertiajs/core/echo";
import { journalEcho } from "@shared/echo";
import { ignoreMissingReloads } from "@/framework/missingPages";
import { markLiveReloadsAutomatic } from "@shared/automaticRequests";
import { watchRequestBursts } from "@/framework/requestBursts";
import { watchBrowserErrors } from "@/framework/browserErrors";
import AppSidebarLayout from "@layouts/AppSidebarLayout.vue";

// Signing in and the first-run setup come before anyone has signed in: they draw no frame.
const PAGE_PREFIXES_WITHOUT_FRAME = ["login/", "setups/"];

// Every page is a controller's page object drawn by a Vue file under a pages folder, core's or a domain's, found by
// its path under that folder.
const pages = Object.fromEntries(
    Object.entries({
        ...import.meta.glob<{ default: DefineComponent }>("./pages/**/*.vue"),
        ...import.meta.glob<{ default: DefineComponent }>("./*/pages/**/*.vue"),
        ...import.meta.glob<{ default: DefineComponent }>("../../domain/*/resources/js/pages/**/*.vue"),
        ...import.meta.glob<{ default: DefineComponent }>("../../domain/Core/*/resources/js/pages/**/*.vue"),
    }).map(([file, load]) => [file.replace(/^.*?\/pages\//, "").replace(/\.vue$/, ""), load]),
);

const browserErrors = watchBrowserErrors(window, import.meta.url, import.meta.env.DEV);

import.meta.hot?.dispose(browserErrors.stop);

if (import.meta.env.DEV) watchRequestBursts();

ignoreMissingReloads();
markLiveReloadsAutomatic();

function layoutOf(name: string): DefineComponent | null {
    if (PAGE_PREFIXES_WITHOUT_FRAME.some((prefix) => name.startsWith(prefix))) return null;

    return AppSidebarLayout as DefineComponent;
}

void createInertiaApp({
    resolve: async (name) => (await pages[name]()).default,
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
