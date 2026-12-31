import { http, router, usePage } from "@inertiajs/vue3";
import { hrefToUrl, isUrlMethodPair, mergeDataIntoQueryString } from "@inertiajs/core";
import type {
    GlobalEventDetails,
    GlobalEventNames,
    GlobalEventResult,
    HttpRequestConfig,
    HttpResponse,
    VisitOptions,
} from "@inertiajs/core";

/**
 * One call of Inertia's router: where it goes, and with which options.
 */
export interface RouterCall {
    href: Parameters<typeof router.visit>[0];
    options: VisitOptions;
}

/**
 * Hands a call on to the next middleware, and after the last one to Inertia.
 */
export type NextVisit = (call: RouterCall) => void;

/**
 * Sends a request on to the next middleware, and after the last one to the journal. An answer of 400 or higher is thrown,
 * as an HttpResponseError that holds it.
 */
export type NextSend = (request: HttpRequestConfig) => Promise<HttpResponse>;

/**
 * What a middleware does at each event of Inertia's router it has something to do at: the event's details in, and false
 * back to stop an event that can be stopped.
 */
export type RouterHandlers = {
    [Name in GlobalEventNames]?: (details: GlobalEventDetails<Name>) => GlobalEventResult<Name>;
};

/**
 * One small change to every visit and reload of Inertia's router, written once and needed in no page.
 */
export interface RouterMiddleware {
    /** Changes a call before Inertia sees it, or stops it by not handing it on. */
    visit?(call: RouterCall, next: NextVisit): void;

    /**
     * Stands around each request Inertia sends, of a visit, a reload, a form or useHttp. What it gives back is the answer
     * its sender gets, so it can hold one back, send another request first, or throw.
     */
    send?(request: HttpRequestConfig, next: NextSend): Promise<HttpResponse>;

    /** Reacts to what happens to a visit. */
    handlers?(): RouterHandlers;
}

/**
 * Puts the middleware on Inertia's router, in this order, and returns the way to take all of it off again.
 */
export function useRouterMiddleware(middlewares: readonly RouterMiddleware[]): () => void {
    const removals = [wrapVisit(middlewares), wrapClient(middlewares), ...middlewares.flatMap(listenAll)];

    return () => removals.forEach((remove) => remove());
}

/**
 * Has every call pass the middlewares first. Links and reloads call the router's visit too, so this one place is enough.
 */
function wrapVisit(middlewares: readonly RouterMiddleware[]): () => void {
    const inertiaVisit = router.visit;

    const passAll = middlewares.reduceRight<NextVisit>(
        (next, middleware) => (call) => (middleware.visit ? middleware.visit(call, next) : next(call)),
        ({ href, options }) => inertiaVisit.call(router, href, options),
    );

    router.visit = (href, options) => passAll({ href, options: (options ?? {}) as VisitOptions });

    return () => void (router.visit = inertiaVisit);
}

/**
 * Has every request pass the middlewares that send, on its way to the client Inertia had.
 */
function wrapClient(middlewares: readonly RouterMiddleware[]): () => void {
    if (middlewares.every((middleware) => middleware.send === undefined)) return () => undefined;

    const client = http.getClient();

    const passAll = middlewares.reduceRight<NextSend>(
        (next, middleware) => (request) => (middleware.send ? middleware.send(request, next) : next(request)),
        (request) => client.request(request),
    );

    http.setClient({ request: passAll });

    return () => http.setClient(client);
}

function listenAll(middleware: RouterMiddleware): (() => void)[] {
    const handlers = middleware.handlers?.() ?? {};

    return (Object.keys(handlers) as GlobalEventNames[]).map((name) => listen(middleware, name));
}

function listen<Name extends GlobalEventNames>(middleware: RouterMiddleware, name: Name): () => void {
    const handler = middleware.handlers?.()[name] as (details: GlobalEventDetails<Name>) => GlobalEventResult<Name>;

    return router.on(name, (event) => handler(event.detail as GlobalEventDetails<Name>));
}

/**
 * The address a call that reads asks for, with its data in the query.
 */
export function addressOfCall({ href, options }: RouterCall): string {
    const [address] = mergeDataIntoQueryString(
        "get",
        hrefToUrl(isUrlMethodPair(href) ? href.url : href),
        (options.data ?? {}) as Record<string, never>,
    );

    return addressOf(hrefToUrl(address));
}

/**
 * The address of the page shown.
 */
export function shownAddress(): string {
    return addressOf(new URL(usePage().url, window.location.origin));
}

function addressOf(url: URL): string {
    return url.pathname + url.search;
}
