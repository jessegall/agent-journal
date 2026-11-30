import { createInertiaApp } from '@inertiajs/vue3';
import type { DefineComponent } from 'vue';
import { hostedPage } from '@/framework/hostedPage';
import { liveTransport } from '@/framework/liveTransport';
import { pressedButtons } from '@/framework/pressedButtons';
import { components, declaredPages } from '@/generated/ui-manifest';
import AppSidebarLayout from '@/components/layout/AppSidebarLayout.vue';
import { followProjectChoice } from '@/composables/useProject';
import { followWindowState } from '@/framework/windowState';

const appName = import.meta.env.VITE_APP_NAME || 'Journal';

/**
 * The pages that sit outside the app shell: signing in.
 */
const pagesWithoutShell = new Set(['login/Index']);

// A page whose controller sends its data and leaves the layout to it: a plain Vue file under pages, found by its name.
const plainPages = import.meta.glob<{ default: DefineComponent }>('./pages/**/*.vue');

pressedButtons.watch();
followProjectChoice();
followWindowState();

void createInertiaApp({
    // Pages come from the generated manifest, so two domains' components of one name never collide. The manifest
    // knows only that each module exports a component, so it is named a component here, where Inertia takes it.
    resolve: async (name) => {
        const plainPage = plainPages[`./pages/${name}.vue`];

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
