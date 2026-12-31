import { createInertiaApp } from "@inertiajs/vue3";
import type { DefineComponent } from "vue";
import { echoLive } from "@inertiajs/core/echo";
import { journalEcho } from "@shared/echo";
import { resolvePage } from "@/framework/pages";
import { ActionResponseMiddleware } from "@/framework/actionResponses";
import { ChildPageMiddleware } from "@/framework/childPage";
import { ExampleHoldMiddleware } from "@/framework/exampleHold";
import { FailedPressMiddleware } from "@/framework/failedPresses";
import { MissingReloadMiddleware } from "@/framework/missingPages";
import { OpenCardMiddleware } from "@/framework/openCard";
import { OpenDialogMiddleware } from "@/framework/openDialog";
import { startOverlayFrame } from "@/framework/overlayFrame";
import { OverlayMiddleware } from "@/framework/overlayVisits";
import { isOverlayFrame } from "@shared/overlay";
import { PasswordQuestionMiddleware } from "@/framework/passwordQuestions";
import { PageReadsMiddleware } from "@/framework/pageReads";
import { TabValuesMiddleware } from "@/framework/tabValues";
import { useRouterMiddleware } from "@/framework/routerMiddleware";
import { markLiveReloadsAutomatic, ownVisitOptions } from "@shared/automaticRequests";
import { watchExamples } from "@shared/examplePage";
import { liveReloads } from "@shared/liveReloadQueue";
import { followWrittenLinks } from "@shared/writtenLinks";
import { passwordPrompt } from "@shared/passwordPrompt";
import { nameTimeZone } from "@shared/viewerTimeZone";
import { PrivateStorageMiddleware } from "@shared/privateStorage";
import { RequestBurstMiddleware } from "@/framework/requestBursts";
import { ShownItemsMiddleware } from "@/framework/shownItems";
import { watchBrowserErrors } from "@/framework/browserErrors";
import { historyClaimRegistry } from "@/framework/historyClaims";
import { pressedControlRegistry } from "@/framework/pressedControls";
import { MaintenanceWaitMiddleware } from "@/framework/maintenanceWait";
import { PagelessAnswerMiddleware } from "@/framework/pagelessAnswers";
import { versionReloader } from "@/framework/versionReloader";
import { scrollKeeper } from "@/framework/scrollKeeper";
import AppSidebarLayout from "@layouts/AppSidebarLayout.vue";

// The colours of the packages, after the journal's own, so those of a package count.
import.meta.glob("../../vendor/*/*/resources/css/journal.css", { eager: true });

// Signing in and the first-run setup come before anyone has signed in: they draw no frame.
const PAGE_PREFIXES_WITHOUT_FRAME = ["login/", "setups/"];

const browserErrors = watchBrowserErrors(window, import.meta.url, import.meta.env.DEV);

import.meta.hot?.dispose(browserErrors.stop);

markLiveReloadsAutomatic();
watchExamples();
liveReloads.start();
pressedControlRegistry.watchPresses();
historyClaimRegistry.watchHistory();
followWrittenLinks();
nameTimeZone();
versionReloader.watchTyping();
scrollKeeper.start();

const developmentMiddleware = import.meta.env.DEV ? [new RequestBurstMiddleware()] : [];

const pageReads = new PageReadsMiddleware(() => liveReloads.takeGathered());
const tabValues = new TabValuesMiddleware();
const isLive = (): boolean => journalEcho().connectionStatus() === "connected";
const childPages = new ChildPageMiddleware(isLive, () => pageReads.takeUnread());

tabValues.watchHistory();

if (isOverlayFrame()) startOverlayFrame();

// Everything that changes how Inertia's router works, each a small class of its own.
useRouterMiddleware([
    // Ahead of the others, so nothing an example would change reaches them.
    new ExampleHoldMiddleware(),
    // Before the others get a visit, as one into the frame over the page is none of this page.
    new OverlayMiddleware(),
    liveReloads,
    new PrivateStorageMiddleware(),
    tabValues,
    childPages,
    new ActionResponseMiddleware(isLive, liveReloads, childPages),
    pageReads,
    new OpenDialogMiddleware(),
    new OpenCardMiddleware(),
    new MissingReloadMiddleware(() => versionReloader.holdsUnsaved()),
    new MaintenanceWaitMiddleware(),
    new PagelessAnswerMiddleware(),
    new FailedPressMiddleware(),
    new PasswordQuestionMiddleware(passwordPrompt),
    versionReloader,
    pressedControlRegistry,
    ...developmentMiddleware,
    // Last, so it sees every name the others ask for.
    new ShownItemsMiddleware(),
]);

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
        color: "var(--loading)",
        delay: 0,
    },
    defaults: { visitOptions: ownVisitOptions },
    // Live props listen through Inertia's own Echo transport, on the tab's one connection.
    live: echoLive({ echo: journalEcho, echoIsConfigured: () => true }),
});
