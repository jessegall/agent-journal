import { createInertiaApp } from "@inertiajs/vue3";
import type { DefineComponent } from "vue";
import { liveTransport } from "@/framework/liveTransport";
import { pressedButtons } from "@/framework/pressedButtons";
import { serializeReloads } from "@/framework/serialReloads";
import AppSidebarLayout from "@layouts/AppSidebarLayout.vue";
import SetupLayout from "@layouts/SetupLayout.vue";
import { followProjectChoice } from "@/composables/useProject";
import { protectVisitResponses } from "@/composables/protectedView";

/**
 * The pages that sit outside the app shell: signing in.
 */
const pagesWithoutShell = new Set(["login/Index"]);

// A setup's steps fill the whole window in their own frame, without the sidebar, but keep the live connection.
const SETUP_STEP_PREFIX = "setups/";

// Every page is a controller's page object drawn by a Vue file under a pages folder, core's or a domain's, found by
// its path under that folder.
const pages = Object.fromEntries(
    Object.entries({
        ...import.meta.glob<{ default: DefineComponent }>("./pages/**/*.vue"),
        ...import.meta.glob<{ default: DefineComponent }>("./*/pages/**/*.vue"),
        ...import.meta.glob<{ default: DefineComponent }>("../../domain/*/resources/js/pages/**/*.vue"),
    }).map(([file, load]) => [file.replace(/^.*?\/pages\//, "").replace(/\.vue$/, ""), load]),
);

// The same entry renders pages on the server, where there is no page to watch: these run only in the browser.
if (!import.meta.env.SSR) {
    pressedButtons.watch();
    serializeReloads();
    followProjectChoice();
    protectVisitResponses();
}

function layoutOf(name: string): DefineComponent | null {
    if (pagesWithoutShell.has(name)) return null;

    return name.startsWith(SETUP_STEP_PREFIX)
        ? (SetupLayout as DefineComponent)
        : (AppSidebarLayout as DefineComponent);
}

void createInertiaApp({
    resolve: async (name) => (await pages[name]()).default,
    // Each page's head title is whole already: its own title and the journal's name (framework/documentTitle).
    title: (title) => title,
    layout: layoutOf,
    // The thin progress bar shows at once on every navigation, so a pressed link answers within a frame.
    progress: {
        color: "#5e64c9",
        delay: 0,
    },
    // Live props listen on the tab's one connection; a hidden tab pauses them and reads them again when shown.
    live: { transport: liveTransport, pauseWhenHidden: true },
});
