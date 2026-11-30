import { createInertiaApp } from '@inertiajs/vue3';
import type { DefineComponent } from 'vue';
import { hostedPage } from '@/framework/hostedPage';
import { liveTransport } from '@/framework/liveTransport';
import { pressedButtons } from '@/framework/pressedButtons';
import { serializeReloads } from '@/framework/serialReloads';
import { components, declaredPages } from '@/generated/ui-manifest';
import AppSidebarLayout from '@/components/layout/AppSidebarLayout.vue';
import { followProjectChoice } from '@/composables/useProject';
import { followWindowState } from '@/framework/windowState';

const appName = import.meta.env.VITE_APP_NAME || 'Journal';

/**
 * The pages that sit outside the app shell: signing in.
 */
const pagesWithoutShell = new Set(['login/Index']);

// A page whose controller sends its page object and leaves the layout to it: a Vue file under a pages folder, core's or
// a domain's, found by its path under that folder.
const plainPages = Object.fromEntries(
    Object.entries({
        ...import.meta.glob<{ default: DefineComponent }>('./pages/**/*.vue'),
        ...import.meta.glob<{ default: DefineComponent }>('./*/pages/**/*.vue'),
        ...import.meta.glob<{ default: DefineComponent }>('../../domain/*/resources/js/pages/**/*.vue'),
    }).map(([file, load]) => [file.replace(/^.*?\/pages\//, '').replace(/\.vue$/, ''), load]),
);

pressedButtons.watch();
serializeReloads();
followProjectChoice();
followWindowState();

void createInertiaApp({
    // Pages come from the generated manifest, so two domains' components of one name never collide. The manifest
    // knows only that each module exports a component, so it is named a component here, where Inertia takes it.
    resolve: async (name) => {
        const plainPage = declaredPages.has(name) ? undefined : plainPages[name];

        if (plainPage !== undefined) {
            return (await plainPage()).default;
        }

        const component = (await components[name]()).default as DefineComponent;

        // A declared page gets its reader's result as page props; the page host hands its component the Data alone.
        return (declaredPages.has(name) ? hostedPage(component) : component) as DefineComponent;
    },
    title: (title) => (title ? `${title} - ${appName}` : appName),
    layout: (name) => (pagesWithoutShell.has(name) ? null : AppSidebarLayout),
    // The thin progress bar shows at once on every navigation, so a pressed link answers within a frame.
    progress: {
        color: '#5e64c9',
        delay: 0,
    },
    // Live props listen on the tab's one connection; a hidden tab pauses them and reads them again when shown.
    live: { transport: liveTransport, pauseWhenHidden: true },
});
