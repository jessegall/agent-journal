import { createInertiaApp } from "@inertiajs/vue3";
import type { DefineComponent } from "vue";
import { echoLive } from "@inertiajs/core/echo";
import { journalEcho } from "@/echo";
import { pressedButtons } from "@/framework/pressedButtons";
import { watchRequestBursts } from "@/framework/requestBursts";
import { watchBrowserErrors } from "@/framework/browserErrors";
import { childPageVisit } from "@/framework/childPageVisits";
import AppSidebarLayout from "@layouts/AppSidebarLayout.vue";
import SetupLayout from "@layouts/SetupLayout.vue";
import { followProjectChoice } from "@/composables/useProject";
import { protectVisitResponses } from "@/composables/protectedView";

/**
 * The pages that sit outside the app shell: signing in.
 */
// Sign-in and the first account's steps come before anyone has signed in: they draw the setup frame alone, with no
// shell and no live connection.
const PAGE_PREFIXES_WITHOUT_SHELL = ["login/", "account/"];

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

const browserErrors = import.meta.env.SSR ? null : watchBrowserErrors(window, import.meta.url, import.meta.env.DEV);

if (browserErrors !== null) import.meta.hot?.dispose(browserErrors.stop);

// The same entry renders pages on the server, where there is no page to watch: these run only in the browser.
if (!import.meta.env.SSR) {
    pressedButtons.watch();

    if (import.meta.env.DEV) {
        watchRequestBursts();
    }
    followProjectChoice();
    protectVisitResponses();
}

function layoutOf(name: string): DefineComponent | null {
    if (PAGE_PREFIXES_WITHOUT_SHELL.some((prefix) => name.startsWith(prefix))) return null;

    return name.startsWith(SETUP_STEP_PREFIX)
        ? (SetupLayout as DefineComponent)
        : (AppSidebarLayout as DefineComponent);
}

void createInertiaApp({
    resolve: async (name) => (await pages[name]()).default,
    // Each page's head title is whole already: its own title and the journal's name (framework/documentTitle).
    title: (title) => title,
    layout: layoutOf,
    withApp: (app) => browserErrors?.attachVueErrors(app),
    // The thin progress bar shows at once on every navigation, so a pressed link answers within a frame.
    progress: {
        color: "#5e64c9",
        delay: 0,
    },
    // Live props listen through Inertia's own Echo transport, on the tab's one connection.
    live: echoLive({ echo: journalEcho, echoIsConfigured: () => true }),
    // A read of a sibling child page selects only that child's props; the server renders no window, so it passes the
    // options on unchanged.
    defaults: {
        visitOptions: (href, options) => (import.meta.env.SSR ? options : childPageVisit(href, options)),
    },
});
