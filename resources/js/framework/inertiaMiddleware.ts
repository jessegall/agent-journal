import type { UrlMethodPair, VisitOptions } from "@inertiajs/core";
import { router } from "@inertiajs/vue3";

/**
 * Where a visit goes, as Inertia's router takes it.
 */
export type VisitTarget = string | URL | UrlMethodPair;

/**
 * A small change Inertia's router makes to a visit's options before it sends it: the visit's target and options in,
 * the options to send out.
 */
export type InertiaMiddleware = (target: VisitTarget, options: VisitOptions) => VisitOptions;

/**
 * The middlewares registered on the router, run in order on every visit and prefetch before Inertia's own copy of each.
 */
class RouterMiddlewareList {
    private readonly middlewares: InertiaMiddleware[] = [];

    private isInstalled = false;

    register(middleware: InertiaMiddleware): void {
        this.middlewares.push(middleware);

        if (!this.isInstalled) {
            this.install();
        }
    }

    optionsFor(target: VisitTarget, options: VisitOptions): VisitOptions {
        return this.middlewares.reduce((changed, middleware) => middleware(target, changed), options);
    }

    private install(): void {
        const visit = router.visit.bind(router);
        const prefetch = router.prefetch.bind(router);

        router.visit = ((target: VisitTarget, options: VisitOptions = {}) =>
            visit(target, this.optionsFor(target, options))) as typeof router.visit;
        router.prefetch = ((target: VisitTarget, options: VisitOptions = {}, prefetchOptions = {}) =>
            prefetch(target, this.optionsFor(target, options), prefetchOptions)) as typeof router.prefetch;
        this.isInstalled = true;
    }
}

const middlewares = new RouterMiddlewareList();

/**
 * Registers a middleware on Inertia's router: every visit, reload, Link and prefetch passes its options through it.
 */
export function registerInertiaMiddleware(middleware: InertiaMiddleware): void {
    middlewares.register(middleware);
}
