import { router } from "@inertiajs/vue3";
import type { GlobalEventDetails, GlobalEventNames, GlobalEventResult } from "@inertiajs/core";

/**
 * What a middleware does at each event of Inertia's router it has something to do at: the event's details in, and false
 * back to stop an event that can be stopped.
 */
export type RouterHandlers = {
    [Name in GlobalEventNames]?: (details: GlobalEventDetails<Name>) => GlobalEventResult<Name>;
};

/**
 * One small change to every visit, reload and prefetch of Inertia's router, written once and needed in no page.
 */
export interface RouterMiddleware {
    handlers(): RouterHandlers;
}

/**
 * Puts the middleware on Inertia's router, in this order, and returns the way to take all of it off again.
 */
export function useRouterMiddleware(middlewares: readonly RouterMiddleware[]): () => void {
    const removals = middlewares.flatMap((middleware) =>
        handlerNames(middleware).map((name) => listen(middleware, name)),
    );

    return () => removals.forEach((remove) => remove());
}

function handlerNames(middleware: RouterMiddleware): GlobalEventNames[] {
    return Object.keys(middleware.handlers()) as GlobalEventNames[];
}

function listen<Name extends GlobalEventNames>(middleware: RouterMiddleware, name: Name): () => void {
    const handler = middleware.handlers()[name] as (details: GlobalEventDetails<Name>) => GlobalEventResult<Name>;

    return router.on(name, (event) => handler(event.detail as GlobalEventDetails<Name>));
}
